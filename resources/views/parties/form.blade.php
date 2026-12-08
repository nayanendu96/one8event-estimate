@extends(request()->hasHeader('X-Panel') ? 'layouts.panel' : 'layouts.form')

@section('title', $party->exists ? 'Edit party' : 'Add party')
@section('panelTitle', $party->exists ? 'Edit party' : 'Add party')
@section('panelSub', $party->exists ? $party->business_name : 'Business, GST details and contact people')
@section('backUrl', route('parties.index'))
@section('backLabel', 'Parties')

@section('formBody')
<form id="recordForm" class="formCard" method="post" action="{{ $party->exists ? route('parties.update', $party) : route('parties.store') }}">
    @csrf
    @if ($party->exists)
        @method('patch')
    @endif

    <h2 class="sectionTitle">Business</h2>
    <div class="fieldGrid">
        <label class="field">
            <span>Business name</span>
            <input type="text" name="business_name" value="{{ old('business_name', $party->business_name) }}" required>
            @error('business_name') <span class="formError">{{ $message }}</span> @enderror
        </label>
        <label class="field">
            <span>Short name</span>
            <input type="text" name="business_shortname" value="{{ old('business_shortname', $party->business_shortname) }}" required>
            @error('business_shortname') <span class="formError">{{ $message }}</span> @enderror
        </label>
    </div>

    <h2 class="sectionTitle">GST details</h2>
    <div class="fieldGrid">
        <label class="field">
            <span>GSTIN</span>
            <input type="text" name="gstin" id="gstin" value="{{ old('gstin', $party->gstin) }}" maxlength="15" autocapitalize="characters">
            @error('gstin') <span class="formError">{{ $message }}</span> @enderror
        </label>
        <label class="field">
            <span>State</span>
            <select name="state" id="state">
                <option value="">Select state</option>
                @foreach ($states as $state)
                    <option value="{{ $state }}" @selected(old('state', $party->state) === $state)>{{ $state }}</option>
                @endforeach
            </select>
            @error('state') <span class="formError">{{ $message }}</span> @enderror
        </label>
    </div>
    <label class="field">
        <span>GST address</span>
        <textarea name="gst_address">{{ old('gst_address', $party->gst_address) }}</textarea>
        @error('gst_address') <span class="formError">{{ $message }}</span> @enderror
    </label>

    <h2 class="sectionTitle">Address</h2>
    <label class="field">
        <span>Current address</span>
        <textarea name="current_address">{{ old('current_address', $party->current_address) }}</textarea>
        @error('current_address') <span class="formError">{{ $message }}</span> @enderror
    </label>

    <div class="sectionHead">
        <h2 class="sectionTitle">Contact persons</h2>
        <button class="btn secondary small" type="button" id="addContact" aria-label="Add contact">
            <i class="fa-solid fa-plus"></i> Add contact
        </button>
    </div>
    <div class="contactList" id="contactList">
        @foreach ($contacts as $index => $contact)
            <div class="contactRow">
                <label class="field">
                    <span>Name</span>
                    <input type="text" name="contacts[{{ $index }}][name]" value="{{ $contact['name'] }}">
                    @error('contacts.'.$index.'.name') <span class="formError">{{ $message }}</span> @enderror
                </label>
                <label class="field">
                    <span>Phone</span>
                    <input type="text" name="contacts[{{ $index }}][phone]" value="{{ $contact['phone'] }}">
                    @error('contacts.'.$index.'.phone') <span class="formError">{{ $message }}</span> @enderror
                </label>
                <button class="btn secondary contactRemove" type="button">Remove</button>
            </div>
        @endforeach
    </div>

    @if ($party->exists)
        @include('partials.history', ['record' => $party, 'noun' => 'Party'])
    @endif
</form>
@endsection

@section('formFooter')
    @php
        $canSaveParty = $party->exists ? auth()->user()->allows('parties.update') : auth()->user()->allows('parties.add');
        $canDeleteParty = $party->exists && auth()->user()->allows('parties.delete');
    @endphp
    @if ($canDeleteParty)
        <button class="btn danger" type="submit" form="recordDeleteForm" data-confirm="Delete {{ $party->business_name }}?">Delete</button>
    @endif
    <span class="spacer"></span>
    <a class="btn secondary" href="{{ route('parties.index') }}" data-panel-close>Cancel</a>
    @if ($canSaveParty)
        <button class="btn" type="submit" form="recordForm">{{ $party->exists ? 'Save changes' : 'Add party' }}</button>
    @endif
    @if ($canDeleteParty)
        <form id="recordDeleteForm" method="post" action="{{ route('parties.destroy', $party) }}">@csrf</form>
    @endif
@endsection

@push('scripts')
<script>
    (function () {
        var stateCodes = @json($stateCodes);
        var gstin = document.getElementById('gstin');
        var state = document.getElementById('state');
        var list = document.getElementById('contactList');
        var addButton = document.getElementById('addContact');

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

        function reindex() {
            list.querySelectorAll('.contactRow').forEach(function (row, index) {
                row.querySelectorAll('input').forEach(function (input) {
                    input.name = input.name.replace(/contacts\[\d+]/, 'contacts[' + index + ']');
                });
            });
        }

        function bindRemove(button) {
            button.addEventListener('click', function () {
                var rows = list.querySelectorAll('.contactRow');
                if (rows.length === 1) {
                    rows[0].querySelectorAll('input').forEach(function (input) {
                        input.value = '';
                    });
                    return;
                }
                button.closest('.contactRow').remove();
                reindex();
            });
        }

        list.querySelectorAll('.contactRemove').forEach(bindRemove);

        addButton.addEventListener('click', function () {
            var row = list.querySelector('.contactRow').cloneNode(true);
            row.querySelectorAll('input').forEach(function (input) {
                input.value = '';
            });
            row.querySelectorAll('.formError').forEach(function (error) {
                error.remove();
            });
            list.appendChild(row);
            reindex();
            bindRemove(row.querySelector('.contactRemove'));
            row.querySelector('input').focus();
        });
    })();
</script>
@endpush
