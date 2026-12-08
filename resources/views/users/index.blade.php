@extends('layouts.settings')

@section('title', 'Settings - Team')

@section('settings')
<section class="card">
    <div class="cardHead">
        <h2>People <span class="cardNote">{{ $users->count() }} {{ \Illuminate\Support\Str::plural('person', $users->count()) }}</span></h2>
        <a class="btn" href="{{ route('users.create') }}" data-panel="{{ route('users.create') }}"><i class="fa-solid fa-plus"></i> Add user</a>
    </div>
    <div class="dirToolbar">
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
                        $roleName = $user->has_login ? ($roles[$user->role] ?? $user->role ?? '—') : '—';
                    @endphp
                    <tr class="dirRow {{ $user->is_active ? '' : 'is-muted' }}" data-panel="{{ route('users.edit', $user) }}">
                        <td>
                            <div class="entity">
                                @if ($user->photo_path)
                                    <img class="avatar" src="{{ route('users.file', [$user, 'photo']) }}" alt="">
                                @else
                                    @include('partials.avatar', ['name' => $user->name])
                                @endif
                                <div class="entityText">
                                    <div class="entityName">
                                        {{ $user->name }}
                                        @if (auth()->id() === $user->id)
                                            <span class="badge is-accent">You</span>
                                        @endif
                                    </div>
                                    @if ($user->username)
                                        <div class="entitySub">{{ $user->username }}</div>
                                    @endif
                                    @if ($user->email)
                                        <div class="entitySub">{{ $user->email }}</div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td>{{ $user->phone ?: '—' }}</td>
                        <td>
                            <div class="badgeRow">
                                @if ($user->has_login)
                                    <span class="badge is-info">Login</span>
                                @endif
                                @if ($user->driverProfile)
                                    <span class="badge is-info">Driver</span>
                                @endif
                                @if ($user->labourProfile)
                                    <span class="badge is-info">Labour</span>
                                @endif
                            </div>
                        </td>
                        <td>
                            @if ($user->has_login)
                                <span class="badge {{ $user->role === 'admin' ? 'is-dark' : '' }}">{{ $roleName }}</span>
                            @else
                                —
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $user->is_active ? 'is-success' : '' }}">{{ $user->is_active ? 'Active' : 'Inactive' }}</span>
                        </td>
                        <td class="actionsCell">
                            <div class="rowMenu">
                                <button type="button" class="iconBtn rowMenuBtn" aria-label="Actions" aria-haspopup="true" aria-expanded="false">
                                    <i class="fa-solid fa-ellipsis-vertical"></i>
                                </button>
                                <div class="rowMenuList" hidden>
                                    <a href="{{ route('users.edit', $user) }}" data-panel="{{ route('users.edit', $user) }}"><i class="fa-solid fa-pen"></i><span>Edit</span></a>
                                    @if (auth()->user()->isAdmin() && !session()->has('impersonator_id') && $user->has_login && $user->is_active && auth()->id() !== $user->id)
                                        <form method="post" action="{{ route('users.impersonate', $user) }}">
                                            @csrf
                                            <button type="submit" data-confirm="Sign in as {{ $user->name }}?"><i class="fa-solid fa-right-to-bracket"></i><span>Log in as</span></button>
                                        </form>
                                    @endif
                                    @unless ($locksAdmin)
                                        <form method="post" action="{{ route('users.active', $user) }}">
                                            @csrf
                                            <input type="hidden" name="is_active" value="{{ $user->is_active ? '0' : '1' }}">
                                            <button type="submit"><i class="fa-solid {{ $user->is_active ? 'fa-user-slash' : 'fa-user-check' }}"></i><span>{{ $user->is_active ? 'Deactivate' : 'Activate' }}</span></button>
                                        </form>
                                    @endunless
                                </div>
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
</section>
<p class="infoStrip"><i class="fa-solid fa-circle-info"></i> People used on jobs. Login, driver and labour can be combined on one person. What each login role can do is set under Roles and access.</p>
@endsection
