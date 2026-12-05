<?php

namespace App\Http\Controllers;

use App\Models\Estimate;
use App\Models\Party;
use App\Models\PartyContact;
use App\Models\Planning;
use App\Services\EstimateBridge;
use App\Services\PlanningSheet;
use App\Support\GstStates;
use Carbon\Carbon;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PartyController extends Controller
{
    public function index()
    {
        $parties = Party::query()
            ->with('contacts')
            ->orderBy('business_name')
            ->get();

        $stats = Estimate::query()
            ->where('is_deleted', 0)
            ->selectRaw('LOWER(TRIM(company_name)) as party_key, COUNT(*) as quotations, MAX(updated_at) as last_at')
            ->groupBy('party_key')
            ->get()
            ->keyBy('party_key');

        return view('parties.index', [
            'parties' => $parties,
            'stats' => $stats,
            'states' => $parties->pluck('state')->filter()->unique()->sort()->values(),
        ]);
    }

    public function show(Party $party)
    {
        EstimateBridge::boot();

        $user = Auth::user();
        $canRates = $user->allows('estimates.rates');
        $canList = $user->allows('estimates.list');
        $canPlanning = $user->allows('planning.manage');
        $zone = new DateTimeZone('Asia/Kolkata');
        $today = (new DateTimeImmutable('now', $zone))->format('Y-m-d');
        $party->load('contacts');

        $estimates = Estimate::query()
            ->where('is_deleted', 0)
            ->whereRaw('LOWER(TRIM(company_name)) = ?', [mb_strtolower(trim((string) $party->business_name))])
            ->orderByDesc('updated_at')
            ->get(['id', 'quotation_number', 'company_name', 'workflow_status', 'grand_total', 'data', 'updated_at']);

        $plans = Planning::query()
            ->with('lines')
            ->whereIn('estimate_id', $estimates->pluck('id'))
            ->get()
            ->keyBy('estimate_id');

        $counts = ['open' => 0, 'accepted' => 0, 'rejected' => 0];
        $values = ['open' => 0.0, 'accepted' => 0.0, 'rejected' => 0.0];
        $timeline = [];
        $upcoming = [];

        foreach ($estimates as $estimate) {
            $status = estimate_workflow_status_normalize($estimate->workflow_status ?? 'open');
            $total = (float) $estimate->grand_total;
            $eventYmd = estimate_parse_event_date_ymd(estimate_extract_event_date($estimate->data ?? ''));
            $number = trim((string) $estimate->quotation_number);
            $counts[$status]++;
            $values[$status] += $total;
            $when = Carbon::parse((string) $estimate->updated_at, 'Asia/Kolkata');

            $timeline[] = [
                'type' => 'quotation',
                'at' => $when->timestamp,
                'when' => $when->diffForHumans(),
                'title' => ($number !== '' ? $number : 'Quotation').' saved as '.estimate_workflow_status_label($status),
                'meta' => $eventYmd !== '' ? 'Event on '.(new DateTimeImmutable($eventYmd, $zone))->format('d M Y') : 'No event date',
                'amount' => $canRates ? '₹'.number_format($total, 0, '.', ',') : null,
                'tone' => $status === 'accepted' ? 'success' : ($status === 'rejected' ? 'danger' : ''),
                'icon' => $status === 'accepted' ? 'fa-check' : ($status === 'rejected' ? 'fa-xmark' : 'fa-file-lines'),
                'url' => $canList ? route('quotations.show', $estimate->id) : null,
            ];

            $plan = $plans->get($estimate->id);

            if ($plan) {
                $planWhen = Carbon::parse((string) $plan->created_at, 'Asia/Kolkata');
                $planned = PlanningSheet::listFigures($plan)['planned'];
                $timeline[] = [
                    'type' => 'planning',
                    'at' => $planWhen->timestamp,
                    'when' => $planWhen->diffForHumans(),
                    'title' => 'Planning started for '.($number !== '' ? $number : 'quotation'),
                    'meta' => $planned ? 'All items have a vendor' : 'Vendors still to be assigned',
                    'amount' => null,
                    'tone' => $planned ? 'success' : 'warning',
                    'icon' => 'fa-clipboard-list',
                    'url' => $canPlanning ? route('planning.show', $plan) : null,
                ];
            }

            if ($status === 'accepted' && $eventYmd !== '' && $eventYmd >= $today) {
                $upcoming[] = [
                    'ymd' => $eventYmd,
                    'number' => $number,
                    'date' => (new DateTimeImmutable($eventYmd, $zone))->format('d M Y'),
                    'url' => $canList ? route('quotations.show', $estimate->id) : null,
                ];
            }
        }

        usort($timeline, fn ($a, $b) => $b['at'] <=> $a['at']);
        usort($upcoming, fn ($a, $b) => strcmp($a['ymd'], $b['ymd']));

        return view('parties.show', [
            'party' => $party,
            'counts' => $counts,
            'values' => $values,
            'timeline' => $timeline,
            'upcoming' => array_slice($upcoming, 0, 4),
            'canRates' => $canRates,
            'quotationTotal' => $estimates->count(),
        ]);
    }

    public function create()
    {
        return view('parties.form', $this->formData(new Party()));
    }

    public function store(Request $request)
    {
        $party = $this->saveParty($request, new Party());

        return redirect()
            ->route('parties.index')
            ->with('status', $party->business_name.' added.');
    }

    public function quick(Request $request)
    {
        $party = $this->saveParty($request, new Party());

        return response()->json([
            'id' => $party->id,
            'name' => $party->business_name,
            'address' => $party->current_address ?: '',
        ]);
    }

    /**
     * Contact people of a party, for the "contact person" picker on a quotation.
     */
    public function contacts(Party $party)
    {
        return response()->json([
            'party' => ['id' => $party->id, 'name' => $party->business_name],
            'contacts' => $this->contactPayload($party),
        ]);
    }

    /**
     * Adds a contact person to a party straight from a quotation. Re-adding someone who is
     * already on the party returns the existing contact instead of creating a duplicate.
     */
    public function addContact(Request $request, Party $party)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
        ]);

        $name = trim((string) $data['name']);
        $phone = $this->blankToNull(trim((string) ($data['phone'] ?? '')));
        $digits = fn (?string $value) => preg_replace('/\D+/', '', (string) $value);

        $sameName = $party->contacts()->get()
            ->filter(fn (PartyContact $contact) => mb_strtolower(trim($contact->name)) === mb_strtolower($name));

        $existing = $sameName->first(fn (PartyContact $contact) => $phone === null
            || $contact->phone === null
            || $digits($contact->phone) === $digits($phone));

        if ($existing) {
            if ($phone !== null && trim((string) $existing->phone) === '') {
                $existing->update(['phone' => $phone]);
            }

            $contact = $existing;
        } else {
            $contact = $party->contacts()->create([
                'name' => $name,
                'phone' => $phone,
                'sort_order' => ((int) $party->contacts()->max('sort_order')) + 1,
            ]);
        }

        return response()->json([
            'contact' => ['id' => $contact->id, 'name' => $contact->name, 'phone' => $contact->phone ?? ''],
            'contacts' => $this->contactPayload($party),
        ]);
    }

    private function contactPayload(Party $party): array
    {
        return $party->contacts()->get()->map(fn (PartyContact $contact) => [
            'id' => $contact->id,
            'name' => $contact->name,
            'phone' => $contact->phone ?? '',
        ])->values()->all();
    }

    public function edit(Party $party)
    {
        $party->load('contacts');

        return view('parties.form', $this->formData($party));
    }

    public function update(Request $request, Party $party)
    {
        $party = $this->saveParty($request, $party);

        return redirect()
            ->route('parties.index')
            ->with('status', $party->business_name.' saved.');
    }

    public function destroy(Party $party)
    {
        $name = $party->business_name;
        $party->delete();

        return redirect()
            ->route('parties.index')
            ->with('status', $name.' deleted.');
    }

    private function formData(Party $party): array
    {
        return [
            'party' => $party,
            'states' => GstStates::names(),
            'stateCodes' => GstStates::byCode(),
            'contacts' => $this->contactRows($party),
        ];
    }

    private function contactRows(Party $party): array
    {
        $old = old('contacts');

        if (is_array($old)) {
            $rows = [];

            foreach ($old as $row) {
                if (!is_array($row)) {
                    continue;
                }

                $rows[] = [
                    'name' => (string) ($row['name'] ?? ''),
                    'phone' => (string) ($row['phone'] ?? ''),
                ];
            }

            return $rows !== [] ? $rows : [['name' => '', 'phone' => '']];
        }

        if ($party->exists && $party->relationLoaded('contacts') && $party->contacts->isNotEmpty()) {
            return $party->contacts->map(fn (PartyContact $contact) => [
                'name' => $contact->name,
                'phone' => $contact->phone ?? '',
            ])->all();
        }

        return [['name' => '', 'phone' => '']];
    }

    private function saveParty(Request $request, Party $party): Party
    {
        $data = $this->validateParty($request, $party);

        return DB::transaction(function () use ($party, $data) {
            $party->fill([
                'business_name' => $data['business_name'],
                'business_shortname' => $data['business_shortname'],
                'gstin' => $data['gstin'],
                'state' => $data['state'],
                'gst_address' => $data['gst_address'],
                'current_address' => $data['current_address'],
            ]);
            $party->save();

            $party->contacts()->delete();

            foreach ($data['contacts'] as $index => $contact) {
                $party->contacts()->create([
                    'name' => $contact['name'],
                    'phone' => $contact['phone'],
                    'sort_order' => $index,
                ]);
            }

            return $party;
        });
    }

    private function validateParty(Request $request, Party $party): array
    {
        $request->merge([
            'business_name' => trim((string) $request->input('business_name', '')),
            'business_shortname' => trim((string) $request->input('business_shortname', '')),
            'gstin' => $this->blankToNull(strtoupper(preg_replace('/\s+/', '', (string) $request->input('gstin', '')))),
            'state' => $this->blankToNull(trim((string) $request->input('state', ''))),
            'gst_address' => $this->blankToNull(trim((string) $request->input('gst_address', ''))),
            'current_address' => $this->blankToNull(trim((string) $request->input('current_address', ''))),
        ]);

        $validated = $request->validate([
            'business_name' => ['required', 'string', 'max:255'],
            'business_shortname' => ['required', 'string', 'max:64', Rule::unique('parties', 'business_shortname')->ignore($party->exists ? $party->id : null)],
            'gstin' => ['nullable', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/'],
            'state' => ['nullable', Rule::in(GstStates::names())],
            'gst_address' => ['nullable', 'string', 'max:1000'],
            'current_address' => ['nullable', 'string', 'max:1000'],
            'contacts' => ['nullable', 'array'],
            'contacts.*.name' => ['nullable', 'string', 'max:255'],
            'contacts.*.phone' => ['nullable', 'string', 'max:32'],
        ], [
            'business_shortname.unique' => 'That short name is already used.',
            'gstin.regex' => 'Enter a valid 15-character GSTIN.',
            'state.in' => 'Choose a state.',
        ]);

        $contacts = [];

        foreach ($validated['contacts'] ?? [] as $index => $row) {
            $name = trim((string) ($row['name'] ?? ''));
            $phone = $this->blankToNull(trim((string) ($row['phone'] ?? '')));

            if ($name === '' && $phone === null) {
                continue;
            }

            if ($name === '') {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'contacts.'.$index.'.name' => 'Enter the contact name.',
                ]);
            }

            $contacts[] = [
                'name' => $name,
                'phone' => $phone,
            ];
        }

        $validated['contacts'] = $contacts;

        return $validated;
    }

    private function blankToNull(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
