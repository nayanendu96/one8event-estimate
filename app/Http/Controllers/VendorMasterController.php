<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\EstimateCategory;
use App\Models\PlanningAdvance;
use App\Models\PlanningLine;
use App\Models\Vendor;
use App\Services\GlobalVendorSheetSync;
use App\Support\GoogleLogin;
use App\Support\GoogleServiceAccount;
use App\Support\GstStates;
use Carbon\Carbon;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class VendorMasterController extends Controller
{
    public function index(Request $request)
    {
        $scope = (string) $request->query('scope', 'all');

        if (!in_array($scope, ['all', 'local', 'global'], true)) {
            $scope = 'all';
        }

        $vendors = Vendor::query()
            ->with('category')
            ->when($scope === 'local', fn ($query) => $query->where('is_global', false))
            ->when($scope === 'global', fn ($query) => $query->where('is_global', true))
            ->orderBy('name')
            ->get();

        $usage = PlanningLine::query()
            ->where('removed', false)
            ->whereNotNull('vendor_id')
            ->selectRaw('vendor_id, COUNT(DISTINCT planning_id) as jobs')
            ->groupBy('vendor_id')
            ->get()
            ->keyBy('vendor_id');

        return view('vendors.index', [
            'vendors' => $vendors,
            'usage' => $usage,
            'categories' => EstimateCategory::query()->orderBy('sort_order')->orderBy('id')->get(['id', 'name']),
            'scope' => $scope,
            'sheetLastSync' => AppSetting::read('vendors.sheet_last_sync'),
            'sheetLastError' => AppSetting::read('vendors.sheet_last_error'),
        ]);
    }

    public function syncSheet(Request $request, GlobalVendorSheetSync $sync)
    {
        if (!is_file(GoogleServiceAccount::credentialsPath()) && !GoogleLogin::hasSheetsToken()) {
            $request->session()->put('google_oauth_sync_after', true);

            return redirect()->route('auth.google.sheets');
        }

        try {
            $result = $sync->sync();

            return redirect()
                ->route('vendors.index', ['scope' => 'global'])
                ->with('status', 'Google Sheet sync finished. '.$result['status']);
        } catch (Throwable $e) {
            return redirect()
                ->route('vendors.index', ['scope' => 'global'])
                ->withErrors(['sheet' => $e->getMessage()]);
        }
    }

    public function sheetHook(Request $request, GlobalVendorSheetSync $sync)
    {
        $given = (string) ($request->header('X-Sheet-Token') ?: $request->input('token', ''));
        $expected = (string) config('services.sheet_hook_token');

        if ($expected === '' || !hash_equals($expected, $given)) {
            abort(403);
        }

        $values = $request->input('values');

        if (!is_array($values) || $values === []) {
            return response()->json(['ok' => false, 'error' => 'Missing sheet values'], 422);
        }

        $matrix = [];

        foreach (array_slice($values, 0, 5000) as $row) {
            if (!is_array($row)) {
                continue;
            }

            $matrix[] = array_map(
                fn ($cell) => trim((string) (is_scalar($cell) ? $cell : '')),
                array_slice($row, 0, 20)
            );
        }

        try {
            return response()->json($sync->syncFromMatrix($matrix));
        } catch (Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    }

    public function show(Vendor $vendor)
    {
        $vendor->load('category');

        $user = Auth::user();
        $canRates = $user->allows('estimates.rates');
        $canPlanning = $user->allows('planning.manage');
        $zone = new DateTimeZone('Asia/Kolkata');
        $today = (new DateTimeImmutable('now', $zone))->format('Y-m-d');

        $lines = PlanningLine::query()
            ->where('vendor_id', $vendor->id)
            ->where('removed', false)
            ->with('planning')
            ->get();

        $advances = PlanningAdvance::query()
            ->where('vendor_id', $vendor->id)
            ->where('party_type', 'vendor')
            ->with('planning')
            ->orderByDesc('paid_on')
            ->orderByDesc('id')
            ->get();

        $money = fn ($amount) => '₹'.number_format((float) $amount, 0, '.', ',');
        $timeline = [];
        $billed = 0.0;
        $done = 0;
        $upcoming = 0;
        $lastUsed = null;

        foreach ($lines->groupBy('planning_id') as $group) {
            $plan = $group->first()->planning;

            if (!$plan) {
                continue;
            }

            $taxable = (float) $group->sum(fn ($line) => (float) $line->amount);
            $gst = (float) $group->sum(fn ($line) => (float) $line->gst_amount);
            $billed += $taxable + $gst;
            $event = $plan->event_date;
            $isPast = $event && $event->format('Y-m-d') < $today;
            $isPast ? $done++ : $upcoming++;

            if ($isPast && (!$lastUsed || $event->gt($lastUsed))) {
                $lastUsed = $event;
            }

            $at = $event ?: $plan->created_at;
            $items = $group->pluck('item_name')->filter()->unique()->values();

            $timeline[] = [
                'type' => 'job',
                'at' => $at->timestamp,
                'when' => $event ? $event->format('d M Y') : 'Date not set',
                'title' => ($plan->company_name ?: 'Job').($isPast ? '' : ' (upcoming)'),
                'meta' => $items->take(3)->implode(', ').($items->count() > 3 ? ' +'.($items->count() - 3).' more' : ''),
                'amount' => $canRates ? $money($taxable + $gst) : null,
                'tone' => $isPast ? 'success' : 'warning',
                'icon' => 'fa-truck-fast',
                'url' => $canPlanning ? route('planning.show', $plan) : null,
            ];
        }

        $paid = 0.0;

        foreach ($advances as $advance) {
            $paid += (float) $advance->amount;
            $date = $advance->paid_on ?: $advance->created_at;
            $mode = strtoupper((string) $advance->mode);

            $timeline[] = [
                'type' => 'payment',
                'at' => $date->timestamp,
                'when' => $date->format('d M Y'),
                'title' => 'Advance paid'.($advance->planning?->company_name ? ' for '.$advance->planning->company_name : ''),
                'meta' => trim(($mode !== '' ? $mode : '').($advance->reference ? ' · Ref '.$advance->reference : '')) ?: 'Payment',
                'amount' => $canRates ? $money($advance->amount) : null,
                'tone' => 'dark',
                'icon' => 'fa-indian-rupee-sign',
                'url' => $advance->planning && $canPlanning ? route('planning.show', $advance->planning) : null,
            ];
        }

        usort($timeline, fn ($a, $b) => $b['at'] <=> $a['at']);

        return view('vendors.show', [
            'vendor' => $vendor,
            'timeline' => $timeline,
            'canRates' => $canRates,
            'jobsDone' => $done,
            'jobsUpcoming' => $upcoming,
            'billed' => round($billed, 2),
            'paid' => round($paid, 2),
            'balance' => round($billed - $paid, 2),
            'lastUsed' => $lastUsed ? $lastUsed->format('d M Y') : null,
        ]);
    }

    public function create()
    {
        return view('vendors.form', $this->formData(new Vendor()));
    }

    public function store(Request $request)
    {
        $vendor = $this->saveVendor($request, new Vendor());

        return redirect()
            ->route('vendors.index')
            ->with('status', $vendor->name.' added.');
    }

    public function edit(Vendor $vendor)
    {
        $this->denyVendor($vendor, 'open');

        return view('vendors.form', $this->formData($vendor));
    }

    public function update(Request $request, Vendor $vendor)
    {
        $this->denyVendor($vendor, 'update');
        $vendor = $this->saveVendor($request, $vendor);

        return redirect()
            ->route('vendors.index')
            ->with('status', $vendor->name.' saved.');
    }

    public function destroy(Vendor $vendor)
    {
        $this->denyVendor($vendor, 'delete');
        $name = $vendor->name;
        $vendor->delete();

        return redirect()
            ->route('vendors.index')
            ->with('status', $name.' deleted.');
    }

    private function denyVendor(Vendor $vendor, string $action): void
    {
        $user = Auth::user();
        $global = (bool) $vendor->is_global;
        $allowed = match ($action) {
            'open' => $global
                ? $user->allowsAny(['vendors.global_edit', 'vendors.global_update'])
                : $user->allowsAny(['vendors.edit', 'vendors.update']),
            'update' => $user->allows($global ? 'vendors.global_update' : 'vendors.update'),
            'delete' => $user->allows($global ? 'vendors.global_delete' : 'vendors.delete'),
            default => false,
        };

        abort_unless($allowed, 403);
    }

    private function formData(Vendor $vendor): array
    {
        return [
            'vendor' => $vendor,
            'states' => GstStates::names(),
            'stateCodes' => GstStates::byCode(),
            'categories' => EstimateCategory::query()->orderBy('sort_order')->orderBy('id')->get(['id', 'name']),
        ];
    }

    private function saveVendor(Request $request, Vendor $vendor): Vendor
    {
        $data = $this->validateVendor($request, $vendor);
        $vendor->fill($data);
        $vendor->save();

        return $vendor;
    }

    private function validateVendor(Request $request, Vendor $vendor): array
    {
        $request->merge([
            'name' => trim((string) $request->input('name', '')),
            'short_name' => trim((string) $request->input('short_name', '')),
            'category_id' => $this->blankToNull(trim((string) $request->input('category_id', ''))),
            'phone' => $this->blankToNull(trim((string) $request->input('phone', ''))),
            'credit_days' => $this->blankToNull(trim((string) $request->input('credit_days', ''))),
            'rate_price' => $this->blankToNull(trim((string) $request->input('rate_price', ''))),
            'rate_unit' => $this->blankToNull(trim((string) $request->input('rate_unit', ''))),
            'gstin' => $this->blankToNull(strtoupper(preg_replace('/\s+/', '', (string) $request->input('gstin', '')))),
            'state' => $this->blankToNull(trim((string) $request->input('state', ''))),
            'gst_address' => $this->blankToNull(trim((string) $request->input('gst_address', ''))),
            'contact_name' => $this->blankToNull(trim((string) $request->input('contact_name', ''))),
            'contact_phone' => $this->blankToNull(trim((string) $request->input('contact_phone', ''))),
            'bank_name' => $this->blankToNull(trim((string) $request->input('bank_name', ''))),
            'account_holder' => $this->blankToNull(trim((string) $request->input('account_holder', ''))),
            'account_number' => $this->blankToNull(preg_replace('/\s+/', '', (string) $request->input('account_number', ''))),
            'ifsc' => $this->blankToNull(strtoupper(preg_replace('/\s+/', '', (string) $request->input('ifsc', '')))),
            'branch' => $this->blankToNull(trim((string) $request->input('branch', ''))),
            'note' => $this->blankToNull(trim((string) $request->input('note', ''))),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'short_name' => ['required', 'string', 'max:64', Rule::unique('vendors', 'short_name')->ignore($vendor->exists ? $vendor->id : null)],
            'category_id' => ['required', 'integer', Rule::exists('estimate_category', 'id')],
            'phone' => ['nullable', 'string', 'max:32'],
            'credit_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'rate_price' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'rate_unit' => ['nullable', Rule::in(array_keys(Vendor::RATE_UNITS))],
            'gstin' => ['nullable', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/'],
            'state' => ['nullable', Rule::in(GstStates::names())],
            'gst_address' => ['nullable', 'string', 'max:1000'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:32'],
            'bank_name' => ['nullable', 'string', 'max:255'],
            'account_holder' => ['nullable', 'string', 'max:255'],
            'account_number' => ['nullable', 'string', 'max:34'],
            'ifsc' => ['nullable', 'regex:/^[A-Z]{4}0[A-Z0-9]{6}$/'],
            'branch' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:2000'],
        ], [
            'short_name.unique' => 'That short name is already used.',
            'category_id.required' => 'Choose a vendor category.',
            'category_id.exists' => 'Choose a vendor category.',
            'gstin.regex' => 'Enter a valid 15-character GSTIN.',
            'state.in' => 'Choose a state.',
            'ifsc.regex' => 'Enter a valid 11-character IFSC.',
            'credit_days.integer' => 'Enter credit days as a whole number.',
            'credit_days.min' => 'Credit days cannot be negative.',
            'credit_days.max' => 'Credit days cannot be more than 365.',
            'rate_price.numeric' => 'Enter the rate price as a number.',
            'rate_price.min' => 'Rate price cannot be negative.',
            'rate_unit.in' => 'Choose how the rate is charged.',
        ]);

        if ($validated['rate_price'] !== null && $validated['rate_unit'] === null) {
            throw ValidationException::withMessages([
                'rate_unit' => 'Choose how the rate is charged.',
            ]);
        }

        if ($validated['rate_unit'] !== null && $validated['rate_price'] === null) {
            throw ValidationException::withMessages([
                'rate_price' => 'Enter the rate price.',
            ]);
        }

        if ($validated['contact_phone'] !== null && $validated['contact_name'] === null) {
            throw ValidationException::withMessages([
                'contact_name' => 'Enter the contact name.',
            ]);
        }

        return $validated;
    }

    private function blankToNull(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
