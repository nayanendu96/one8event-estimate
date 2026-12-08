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

<section class="card">
    <div class="cardHead">
        <h2>Team logins <span class="cardNote">{{ $members->count() }} {{ \Illuminate\Support\Str::plural('person', $members->count()) }}</span></h2>
    </div>
    <div class="cardBody">
        <form class="formCard" method="post" action="{{ route('settings.login.members') }}" autocomplete="off">
            @csrf
            <div class="fieldGrid">
                <label class="field">
                    <span>Name</span>
                    <input type="text" name="name" value="{{ old('name') }}" required>
                    @error('name') <span class="formError">{{ $message }}</span> @enderror
                </label>
                <label class="field">
                    <span>Organization email</span>
                    <input type="email" name="email" value="{{ old('email') }}" required placeholder="{{ $domain ? 'name@'.$domain : 'name@yourcompany.com' }}">
                    @error('email') <span class="formError">{{ $message }}</span> @enderror
                </label>
                <label class="field">
                    <span>Role</span>
                    <select name="role">
                        @foreach ($roles as $roleKey => $roleLabel)
                            <option value="{{ $roleKey }}" @selected(old('role', 'manager') === $roleKey)>{{ $roleLabel }}</option>
                        @endforeach
                    </select>
                    @error('role') <span class="formError">{{ $message }}</span> @enderror
                </label>
            </div>
            <button class="btn" type="submit"><i class="fa-solid fa-user-plus"></i> Add team login</button>
        </form>
    </div>
    <div class="tableWrap">
        <table class="data">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($members as $member)
                    <tr class="{{ $member->is_active ? '' : 'is-muted' }}">
                        <td>
                            <a href="{{ route('users.edit', $member) }}">{{ $member->name }}</a>
                            @if (auth()->id() === $member->id)
                                <span class="badge is-accent">You</span>
                            @endif
                        </td>
                        <td>{{ $member->email ?: '—' }}</td>
                        <td>{{ $roles[$member->role] ?? $member->role ?? '—' }}</td>
                        <td><span class="badge {{ $member->is_active ? 'is-success' : '' }}">{{ $member->is_active ? 'Active' : 'Inactive' }}</span></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="empty">No team logins yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
<p class="infoStrip"><i class="fa-solid fa-circle-info"></i> Add a person here with their organization email. They sign in with Google using that address. Drivers and labour stay under Team.</p>
@endsection
