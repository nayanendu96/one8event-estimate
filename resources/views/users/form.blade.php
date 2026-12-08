@extends(request()->hasHeader('X-Panel') ? 'layouts.panel' : 'layouts.form')

@section('title', $user->exists ? 'Edit person' : 'Add person')
@section('panelTitle', $user->exists ? 'Edit person' : 'Add person')
@section('panelSub', $user->exists ? $user->name : 'Login, driver and labour details')
@section('backUrl', route('users.index'))
@section('backLabel', 'Team')

@section('formBody')
@php
    $submitted = old('person_form') !== null;
    $loginOn = $submitted ? (bool) old('has_login') : (bool) $user->has_login;
    $driverOn = $submitted ? (bool) old('is_driver') : $user->driverProfile !== null;
    $labourOn = $submitted ? (bool) old('is_labour') : $user->labourProfile !== null;
    $activeOn = $submitted ? (bool) old('is_active') : (bool) ($user->exists ? $user->is_active : true);
    $driver = $user->driverProfile;
    $labour = $user->labourProfile;
@endphp

<form id="recordForm" class="formCard" method="post" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" enctype="multipart/form-data">
    @csrf
    @if ($user->exists)
        @method('patch')
    @endif
    <input type="hidden" name="person_form" value="1">

    <label class="field">
        <span>Name</span>
        <input type="text" name="name" value="{{ old('name', $user->name) }}" required>
        @error('name') <span class="formError">{{ $message }}</span> @enderror
    </label>

    <div class="fieldGrid">
        <label class="field">
            <span>Phone</span>
            <input type="text" name="phone" value="{{ old('phone', $user->phone) }}">
            @error('phone') <span class="formError">{{ $message }}</span> @enderror
        </label>
        <div class="field activeRow">
            <span>Status</span>
            <label>
                <input type="checkbox" name="is_active" value="1" @checked($activeOn)>
                Active
            </label>
            @error('role') <span class="formError">{{ $message }}</span> @enderror
        </div>
    </div>

    <label class="field">
        <span>Address</span>
        <textarea name="address">{{ old('address', $user->address) }}</textarea>
        @error('address') <span class="formError">{{ $message }}</span> @enderror
    </label>

    <label class="field">
        <span>Photo</span>
        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
        <span>Required when this person is a driver.</span>
        @if ($user->photo_path)
            <span class="currentFile">
                <img src="{{ route('users.file', [$user, 'photo']) }}" alt="Current photo">
            </span>
        @endif
        @error('photo') <span class="formError">{{ $message }}</span> @enderror
    </label>

    <p class="optionHint">Choose what this person is. More than one is allowed.</p>
    <div class="checkRow">
        <label><input class="optionToggle" type="checkbox" name="has_login" value="1" @checked($loginOn)> Login</label>
        <label><input class="optionToggle" type="checkbox" name="is_driver" value="1" @checked($driverOn)> Driver</label>
        <label><input class="optionToggle" type="checkbox" name="is_labour" value="1" @checked($labourOn)> Labour</label>
    </div>
    @error('options') <p class="formError">{{ $message }}</p> @enderror

    <section class="personSection {{ $loginOn ? 'is-on' : '' }}" data-section="has_login">
        <h2 class="sectionTitle">Login</h2>
        <div class="fieldGrid">
            <label class="field">
                <span>Username</span>
                <input type="text" name="username" value="{{ old('username', $user->username) }}" autocomplete="off">
                @error('username') <span class="formError">{{ $message }}</span> @enderror
            </label>
            <label class="field">
                <span>Password</span>
                <input type="password" name="password" autocomplete="new-password" placeholder="{{ $user->exists && $user->has_login ? 'Leave blank to keep the current password' : '' }}">
                @error('password') <span class="formError">{{ $message }}</span> @enderror
            </label>
        </div>
        <label class="field">
            <span>Organization email (Google sign-in)</span>
            <input type="email" name="email" value="{{ old('email', $user->email) }}" autocomplete="off" placeholder="name@yourcompany.com">
            <span>{{ \App\Support\GoogleLogin::enabled() ? 'Required. This person signs in with Google using this email.' : 'Optional if a username and password are set. They can sign in with Google using this email.' }}</span>
            @error('email') <span class="formError">{{ $message }}</span> @enderror
        </label>
        <label class="field">
            <span>Role</span>
            <select name="role">
                @foreach ($roles as $roleKey => $roleLabel)
                    <option value="{{ $roleKey }}" @selected(old('role', $user->role) === $roleKey)>{{ $roleLabel }}</option>
                @endforeach
            </select>
        </label>
    </section>

    <section class="personSection {{ $driverOn ? 'is-on' : '' }}" data-section="is_driver">
        <h2 class="sectionTitle">Driver</h2>
        <div class="fieldGrid">
            <label class="field">
                <span>Licence number</span>
                <input type="text" name="licence_number" value="{{ old('licence_number', $driver?->licence_number) }}">
                @error('licence_number') <span class="formError">{{ $message }}</span> @enderror
            </label>
            <label class="field">
                <span>Licence expiry</span>
                <input type="date" name="licence_expiry" value="{{ old('licence_expiry', $driver?->licence_expiry?->format('Y-m-d')) }}">
                @error('licence_expiry') <span class="formError">{{ $message }}</span> @enderror
            </label>
        </div>
        <label class="field">
            <span>Licence image</span>
            <input type="file" name="licence_image" accept="image/jpeg,image/png,image/webp">
            @if ($driver?->licence_image_path)
                <span class="currentFile">
                    <img src="{{ route('users.file', [$user, 'licence']) }}" alt="Current licence">
                </span>
            @endif
            @error('licence_image') <span class="formError">{{ $message }}</span> @enderror
        </label>
        <div class="fieldGrid">
            <label class="field">
                <span>Vehicle number</span>
                <input type="text" name="vehicle_number" value="{{ old('vehicle_number', $driver?->vehicle_number) }}">
                @error('vehicle_number') <span class="formError">{{ $message }}</span> @enderror
            </label>
            <label class="field">
                <span>Vehicle type</span>
                <input type="text" name="vehicle_type" value="{{ old('vehicle_type', $driver?->vehicle_type) }}" placeholder="Car, tempo, bus">
                @error('vehicle_type') <span class="formError">{{ $message }}</span> @enderror
            </label>
        </div>
    </section>

    <section class="personSection {{ $labourOn ? 'is-on' : '' }}" data-section="is_labour">
        <h2 class="sectionTitle">Labour</h2>
        <label class="field">
            <span>Aadhaar number</span>
            <input type="text" name="aadhaar_number" value="{{ old('aadhaar_number', $labour?->aadhaar_number) }}" inputmode="numeric">
            @error('aadhaar_number') <span class="formError">{{ $message }}</span> @enderror
        </label>
        <div class="fieldGrid">
            <label class="field">
                <span>Aadhaar front</span>
                <input type="file" name="aadhaar_front" accept="image/jpeg,image/png,image/webp">
                @if ($labour?->aadhaar_front_path)
                    <span class="currentFile">
                        <img src="{{ route('users.file', [$user, 'aadhaar-front']) }}" alt="Aadhaar front">
                    </span>
                @endif
                @error('aadhaar_front') <span class="formError">{{ $message }}</span> @enderror
            </label>
            <label class="field">
                <span>Aadhaar back</span>
                <input type="file" name="aadhaar_back" accept="image/jpeg,image/png,image/webp">
                @if ($labour?->aadhaar_back_path)
                    <span class="currentFile">
                        <img src="{{ route('users.file', [$user, 'aadhaar-back']) }}" alt="Aadhaar back">
                    </span>
                @endif
                @error('aadhaar_back') <span class="formError">{{ $message }}</span> @enderror
            </label>
        </div>
        <div class="fieldGrid">
            <label class="field">
                <span>Bank name</span>
                <input type="text" name="bank_name" value="{{ old('bank_name', $labour?->bank_name) }}">
                @error('bank_name') <span class="formError">{{ $message }}</span> @enderror
            </label>
            <label class="field">
                <span>Account holder</span>
                <input type="text" name="account_name" value="{{ old('account_name', $labour?->account_name) }}">
                @error('account_name') <span class="formError">{{ $message }}</span> @enderror
            </label>
        </div>
        <div class="fieldGrid">
            <label class="field">
                <span>Account number</span>
                <input type="text" name="account_number" value="{{ old('account_number', $labour?->account_number) }}" inputmode="numeric">
                @error('account_number') <span class="formError">{{ $message }}</span> @enderror
            </label>
            <label class="field">
                <span>IFSC</span>
                <input type="text" name="ifsc" value="{{ old('ifsc', $labour?->ifsc) }}">
                @error('ifsc') <span class="formError">{{ $message }}</span> @enderror
            </label>
        </div>
        <div class="fieldGrid">
            <label class="field">
                <span>Branch</span>
                <input type="text" name="branch" value="{{ old('branch', $labour?->branch) }}">
                @error('branch') <span class="formError">{{ $message }}</span> @enderror
            </label>
            <label class="field">
                <span>Passbook or cancelled cheque</span>
                <input type="file" name="passbook" accept="image/jpeg,image/png,image/webp">
                @if ($labour?->passbook_path)
                    <span class="currentFile">
                        <img src="{{ route('users.file', [$user, 'passbook']) }}" alt="Passbook">
                    </span>
                @endif
                @error('passbook') <span class="formError">{{ $message }}</span> @enderror
            </label>
        </div>
    </section>

    @if ($user->exists)
        @include('partials.history', ['record' => $user, 'noun' => 'Person'])
    @endif
</form>
@endsection

@section('formFooter')
    @if ($user->exists && $user->has_login && $user->is_active && auth()->id() !== $user->id && auth()->user()->isAdmin() && !session()->has('impersonator_id'))
        <form method="post" action="{{ route('users.impersonate', $user) }}">
            @csrf
            <button class="btn secondary" type="submit" data-confirm="Sign in as {{ $user->name }}?">Log in as {{ $user->name }}</button>
        </form>
    @endif
    <span class="spacer"></span>
    <a class="btn secondary" href="{{ route('users.index') }}" data-panel-close>Cancel</a>
    <button class="btn" type="submit" form="recordForm">{{ $user->exists ? 'Save changes' : 'Add person' }}</button>
@endsection

@push('scripts')
<script>
    function syncPersonSections() {
        document.querySelectorAll('.personSection').forEach(function (section) {
            var input = document.querySelector('[name="' + section.dataset.section + '"]');
            section.classList.toggle('is-on', !!(input && input.checked));
        });
    }

    document.querySelectorAll('.optionToggle').forEach(function (input) {
        input.addEventListener('change', syncPersonSections);
    });
    syncPersonSections();
</script>
@endpush
