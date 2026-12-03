<?php

namespace App\Http\Controllers;

use App\Models\Party;
use App\Models\PartyContact;
use App\Support\GstStates;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PartyController extends Controller
{
    public function index()
    {
        $parties = Party::query()
            ->withCount('contacts')
            ->orderBy('business_name')
            ->get();

        return view('parties.index', [
            'parties' => $parties,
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
