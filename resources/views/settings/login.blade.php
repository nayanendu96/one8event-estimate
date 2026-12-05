@extends('layouts.settings')

@section('title', 'Settings - Sign-in')

@section('settings')
<section class="card">
    <div class="cardHead">
        <h2>Google sign-in <span class="cardNote">Let team members log in with their organization email</span></h2>
    </div>
    <div class="cardBody">
        <form class="formCard" method="post" action="{{ route('settings.login.update') }}" autocomplete="off">
            @csrf
            @method('put')

            <div class="field activeRow">
                <span>Status</span>
                <label>
                    <input type="checkbox" name="enabled" value="1" @checked(old('enabled', $enabled ? '1' : null))>
                    Turn on "Sign in with Google" on the login page
                </label>
            </div>

            <label class="field">
                <span>Client ID</span>
                <input type="text" name="client_id" value="{{ old('client_id', $clientId) }}" autocomplete="off" placeholder="1234567890-abc.apps.googleusercontent.com">
                @error('client_id') <span class="formError">{{ $message }}</span> @enderror
            </label>

            <label class="field">
                <span>Client secret</span>
                <input type="password" name="client_secret" autocomplete="new-password" placeholder="{{ $hasSecret ? 'Saved. Leave blank to keep it' : '' }}">
                @error('client_secret') <span class="formError">{{ $message }}</span> @enderror
            </label>

            <label class="field">
                <span>Allowed email domain (optional)</span>
                <input type="text" name="domain" value="{{ old('domain', $domain) }}" placeholder="yourcompany.com">
                <span>Only emails ending with this domain can sign in.</span>
                @error('domain') <span class="formError">{{ $message }}</span> @enderror
            </label>

            <label class="field">
                <span>Authorized redirect URI</span>
                <input type="text" value="{{ $redirectUri }}" readonly onclick="this.select()">
                <span>Add this exact address under "Authorized redirect URIs" in the Google Cloud OAuth client.</span>
            </label>

            <button class="btn" type="submit"><i class="fa-solid fa-floppy-disk"></i> Save</button>
        </form>
    </div>
</section>
<p class="infoStrip"><i class="fa-solid fa-circle-info"></i> Only people added under Team with Login turned on and a matching email can sign in. Username and password login keeps working.</p>
@endsection
