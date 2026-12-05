<?php

namespace App\Http\Controllers;

use App\Models\EstimateCategory;
use App\Models\Vendor;
use App\Support\GstStates;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class VendorMasterController extends Controller
{
    public function index()
    {
        $vendors = Vendor::query()
            ->with('category')
            ->orderBy('name')
            ->get();

        return view('vendors.index', [
            'vendors' => $vendors,
            'categories' => EstimateCategory::query()->orderBy('id')->get(['id', 'name']),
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
        return view('vendors.form', $this->formData($vendor));
    }

    public function update(Request $request, Vendor $vendor)
    {
        $vendor = $this->saveVendor($request, $vendor);

        return redirect()
            ->route('vendors.index')
            ->with('status', $vendor->name.' saved.');
    }

    public function destroy(Vendor $vendor)
    {
        $name = $vendor->name;
        $vendor->delete();

        return redirect()
            ->route('vendors.index')
            ->with('status', $name.' deleted.');
    }

    private function formData(Vendor $vendor): array
    {
        return [
            'vendor' => $vendor,
            'states' => GstStates::names(),
            'stateCodes' => GstStates::byCode(),
            'categories' => EstimateCategory::query()->orderBy('id')->get(['id', 'name']),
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
