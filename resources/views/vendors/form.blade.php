@extends('layouts.admin')

@section('title', $vendor->exists ? 'Edit vendor' : 'Add vendor')

@section('content')
<div class="pageHead">
    <h1>{{ $vendor->exists ? 'Edit vendor' : 'Add vendor' }}</h1>
    <a class="btn" href="{{ route('vendors.index') }}">Back</a>
</div>

@if ($errors->any())
    <p class="formError">Fix the highlighted fields.</p>
@endif

<form class="formCard" method="post" action="{{ $vendor->exists ? route('vendors.update', $vendor) : route('vendors.store') }}">
    @csrf
    @if ($vendor->exists)
        @method('patch')
    @endif

    <h2 class="sectionTitle">Vendor</h2>
    <div class="fieldGrid">
        <label class="field">
            <span>Vendor name</span>
            <input type="text" name="name" value="{{ old('name', $vendor->name) }}" required>
            @error('name') <span class="formError">{{ $message }}</span> @enderror
        </label>
        <label class="field">
            <span>Short name</span>
            <input type="text" name="short_name" value="{{ old('short_name', $vendor->short_name) }}" required>
            @error('short_name') <span class="formError">{{ $message }}</span> @enderror
        </label>
        <label class="field">
            <span>Vendor category</span>
            <select name="category_id" required>
                <option value="">Select category</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) old('category_id', $vendor->category_id) === (string) $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            @error('category_id') <span class="formError">{{ $message }}</span> @enderror
        </label>
        <label class="field">
            <span>Phone number</span>
            <input type="text" name="phone" value="{{ old('phone', $vendor->phone) }}">
            @error('phone') <span class="formError">{{ $message }}</span> @enderror
        </label>
        <label class="field">
            <span>Credit days</span>
            <input type="number" name="credit_days" value="{{ old('credit_days', $vendor->credit_days) }}" min="0" max="365" step="1" inputmode="numeric">
            @error('credit_days') <span class="formError">{{ $message }}</span> @enderror
        </label>
    </div>
    <div class="fieldGrid">
        <label class="field">
            <span>Rate price</span>
            <input type="number" name="rate_price" value="{{ old('rate_price', $vendor->rate_price) }}" min="0" max="99999999.99" step="0.01" inputmode="decimal">
            @error('rate_price') <span class="formError">{{ $message }}</span> @enderror
        </label>
        <label class="field">
            <span>Charged as</span>
            <select name="rate_unit">
                <option value="">Select rate</option>
                @foreach (\App\Models\Vendor::RATE_UNITS as $value => $label)
                    <option value="{{ $value }}" @selected(old('rate_unit', $vendor->rate_unit) === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error('rate_unit') <span class="formError">{{ $message }}</span> @enderror
        </label>
    </div>
    <label class="field">
        <span>Note</span>
        <textarea name="note" maxlength="2000" rows="4">{{ old('note', $vendor->note) }}</textarea>
        @error('note') <span class="formError">{{ $message }}</span> @enderror
    </label>

    <h2 class="sectionTitle">GST details</h2>
    <div class="fieldGrid">
        <label class="field">
            <span>GSTIN</span>
            <input type="text" name="gstin" id="gstin" value="{{ old('gstin', $vendor->gstin) }}" maxlength="15" autocapitalize="characters">
            @error('gstin') <span class="formError">{{ $message }}</span> @enderror
        </label>
        <label class="field">
            <span>State</span>
            <select name="state" id="state">
                <option value="">Select state</option>
                @foreach ($states as $state)
                    <option value="{{ $state }}" @selected(old('state', $vendor->state) === $state)>{{ $state }}</option>
                @endforeach
            </select>
            @error('state') <span class="formError">{{ $message }}</span> @enderror
        </label>
    </div>
    <label class="field">
        <span>GST address</span>
        <textarea name="gst_address">{{ old('gst_address', $vendor->gst_address) }}</textarea>
        @error('gst_address') <span class="formError">{{ $message }}</span> @enderror
    </label>

    <h2 class="sectionTitle">Contact person</h2>
    <div class="fieldGrid">
        <label class="field">
            <span>Name</span>
            <input type="text" name="contact_name" value="{{ old('contact_name', $vendor->contact_name) }}">
            @error('contact_name') <span class="formError">{{ $message }}</span> @enderror
        </label>
        <label class="field">
            <span>Phone number</span>
            <input type="text" name="contact_phone" value="{{ old('contact_phone', $vendor->contact_phone) }}">
            @error('contact_phone') <span class="formError">{{ $message }}</span> @enderror
        </label>
    </div>

    <h2 class="sectionTitle">Bank</h2>
    <div class="fieldGrid">
        <label class="field">
            <span>Bank name</span>
            <input type="text" name="bank_name" value="{{ old('bank_name', $vendor->bank_name) }}">
            @error('bank_name') <span class="formError">{{ $message }}</span> @enderror
        </label>
        <label class="field">
            <span>Account holder</span>
            <input type="text" name="account_holder" value="{{ old('account_holder', $vendor->account_holder) }}">
            @error('account_holder') <span class="formError">{{ $message }}</span> @enderror
        </label>
        <label class="field">
            <span>Account number</span>
            <input type="text" name="account_number" value="{{ old('account_number', $vendor->account_number) }}">
            @error('account_number') <span class="formError">{{ $message }}</span> @enderror
        </label>
        <label class="field">
            <span>IFSC</span>
            <input type="text" name="ifsc" value="{{ old('ifsc', $vendor->ifsc) }}" maxlength="11" autocapitalize="characters">
            @error('ifsc') <span class="formError">{{ $message }}</span> @enderror
        </label>
        <label class="field">
            <span>Branch</span>
            <input type="text" name="branch" value="{{ old('branch', $vendor->branch) }}">
            @error('branch') <span class="formError">{{ $message }}</span> @enderror
        </label>
    </div>

    <div class="formActions">
        <button class="btn" type="submit">Save vendor</button>
    </div>
</form>
@endsection

@push('scripts')
<script>
    (function () {
        var stateCodes = @json($stateCodes);
        var gstin = document.getElementById('gstin');
        var state = document.getElementById('state');
        var appliedCode = gstin.value.replace(/\s+/g, '').toUpperCase().slice(0, 2);

        function fillState() {
            var value = gstin.value.replace(/\s+/g, '').toUpperCase();
            gstin.value = value;
            var code = value.slice(0, 2);
            if (code.length < 2 || code === appliedCode) {
                return;
            }
            appliedCode = code;
            var name = stateCodes[code];
            if (name) {
                state.value = name;
            }
        }

        gstin.addEventListener('input', fillState);
    })();
</script>
@endpush
