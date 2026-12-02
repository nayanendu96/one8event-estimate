@extends('layouts.admin')

@section('title', 'Users')

@section('content')
<div class="pageHead">
    <h1>Users</h1>
    <a class="btn" href="{{ route('users.create') }}">Add person</a>
</div>

<p class="lead">People used on jobs. Login, driver, and labour can be combined on one person.</p>

@if (session('status'))
    <p class="notice">{{ session('status') }}</p>
@endif

@if ($errors->any())
    <p class="formError">{{ $errors->first() }}</p>
@endif

<div class="filterBar">
    <div class="filterPills">
        @foreach (['all' => 'All', 'login' => 'Login', 'driver' => 'Driver', 'labour' => 'Labour'] as $key => $label)
            <a href="{{ route('users.index', $key === 'all' ? [] : ['kind' => $key]) }}" @if ($kind === $key) class="is-active" aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </div>
</div>

<div class="tableWrap">
    <table class="data">
        <thead>
            <tr>
                <th>Name</th>
                <th>Phone</th>
                <th>Kind</th>
                <th>Role</th>
                <th>Status</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($users as $user)
                @php
                    $locksAdmin = $user->role === 'admin' && $user->has_login && $user->is_active && $activeAdminCount <= 1;
                @endphp
                <tr class="{{ $user->is_active ? '' : 'is-muted' }}">
                    <td>
                        <div class="who">
                            @if ($user->photo_path)
                                <img class="avatar" src="{{ route('users.file', [$user, 'photo']) }}" alt="">
                            @endif
                            <span>
                                {{ $user->name }}
                                @if (auth()->id() === $user->id)
                                    <span class="badge">You</span>
                                @endif
                            </span>
                        </div>
                    </td>
                    <td>{{ $user->phone ?: '—' }}</td>
                    <td>
                        <div class="badgeRow">
                            @if ($user->has_login)
                                <span class="badge">Login</span>
                            @endif
                            @if ($user->driverProfile)
                                <span class="badge">Driver</span>
                            @endif
                            @if ($user->labourProfile)
                                <span class="badge">Labour</span>
                            @endif
                        </div>
                    </td>
                    <td>{{ $user->has_login ? ($roles[$user->role] ?? $user->role ?? '—') : '—' }}</td>
                    <td>{{ $user->is_active ? 'Active' : 'Inactive' }}</td>
                    <td>
                        <div class="actions">
                            <a class="btn" href="{{ route('users.edit', $user) }}">Edit</a>
                            @unless ($locksAdmin)
                                <form method="post" action="{{ route('users.active', $user) }}">
                                    @csrf
                                    <input type="hidden" name="is_active" value="{{ $user->is_active ? '0' : '1' }}">
                                    <button class="btn" type="submit">{{ $user->is_active ? 'Deactivate' : 'Activate' }}</button>
                                </form>
                            @endunless
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="empty">No people in this list.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
