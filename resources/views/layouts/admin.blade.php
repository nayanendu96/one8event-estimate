@hasSection('doctype'){!! $__env->yieldContent('doctype') !!}@else<!DOCTYPE html>@endif
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Quotations')</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet">
    <link href="{{ asset('css/admin.css') }}?v=20" rel="stylesheet">
    <link rel="icon" type="image/png" href="{{ asset('images/one8-logo.png') }}?v=1">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
    @stack('head')
</head>
<body @hasSection('bodyClass') class="@yield('bodyClass')" @endif>
    @include('partials.version-banner')
    @php
        $account = auth()->user();
        $canUsers = $account->allows('users.manage');
        $canItems = $account->allowsAny(\App\Support\Access::actions('items'));
        $canParties = $account->allowsAny(\App\Support\Access::actions('parties'));
        $canVendors = $account->allowsAny(array_merge(\App\Support\Access::actions('vendors'), ['vendors.global_add', 'vendors.global_edit', 'vendors.global_update', 'vendors.global_delete']));
        $canCategories = $account->allowsAny(\App\Support\Access::actions('categories'));
        $canSettings = $canUsers || $canItems || $canParties || $canVendors || $canCategories;
        $canPlanning = $account->allows('planning.manage');
        $canEstimateList = $account->allows('estimates.list');
        $canEstimateCreate = $account->allows('estimates.create');
        $inSettings = request()->routeIs('settings.*', 'users.*', 'items.*', 'categories.*', 'access.*', 'parties.*', 'vendors.*');
        $estimateUrl = $canEstimateList
            ? ($account->isManager() ? route('estimates.manager') : route('estimates.index'))
            : route('estimate.editor');
        $roleLabel = \App\Support\Access::roles()[$account->role] ?? ucfirst((string) $account->role);
    @endphp
    <div class="app">
        <aside class="sidebar" id="sidebar" aria-label="Main menu">
            <a class="sideBrand" href="{{ route('home') }}">
                <img src="{{ asset('images/one8-logo-light.png') }}?v=1" alt="One8 Event">
            </a>
            <nav class="sideNav">
                @if ($canEstimateList || $canPlanning || $canEstimateCreate)
                    <p class="sideLabel">Workspace</p>
                @endif
                @if ($canEstimateList)
                    <a class="sideLink @if (request()->routeIs('home')) is-current @endif" href="{{ route('home') }}">
                        <i class="fa-solid fa-table-columns"></i>
                        <span>Dashboard</span>
                    </a>
                    <a class="sideLink @if (request()->routeIs('estimates.index', 'estimates.manager', 'quotations.*') || (request()->routeIs('estimate.editor') && request()->query('id', '') !== '')) is-current @endif" href="{{ $estimateUrl }}">
                        <i class="fa-solid fa-file-lines"></i>
                        <span>Quotations</span>
                    </a>
                @endif
                @if ($canEstimateCreate)
                    <a class="sideLink @if (request()->routeIs('estimate.editor') && request()->query('id', '') === '') is-current @endif" href="{{ route('estimate.editor') }}">
                        <i class="fa-solid fa-plus"></i>
                        <span>New quotation</span>
                    </a>
                @endif
                @if ($canPlanning)
                    <a class="sideLink @if (request()->routeIs('planning.*')) is-current @endif" href="{{ route('planning.index') }}">
                        <i class="fa-solid fa-clipboard-list"></i>
                        <span>Planning</span>
                    </a>
                @endif
                @if ($canSettings)
                    <p class="sideLabel">System</p>
                    <a class="sideLink @if ($inSettings) is-current @endif" href="{{ route('settings.index') }}">
                        <i class="fa-solid fa-gear"></i>
                        <span>Settings</span>
                    </a>
                @endif
            </nav>
        </aside>
        <div class="sideBackdrop" id="sideBackdrop"></div>
        <div class="mainCol">
            <header class="topbar">
                <button type="button" class="menuBtn" id="menuBtn" aria-label="Open menu" aria-controls="sidebar">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <span class="topSpacer"></span>
                <div class="topuser">
                    <div class="who">
                        @include('partials.avatar', ['name' => $account->name])
                        <div>
                            <span class="name">{{ $account->name }}</span>
                            <span class="role">{{ $roleLabel }}</span>
                        </div>
                    </div>
                    <form method="post" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit">Log out</button>
                    </form>
                </div>
            </header>
            @if (session()->has('impersonator_id'))
                <div class="impersonateBar">
                    <span>Signed in as {{ $account->name }}</span>
                    <form method="post" action="{{ route('impersonation.leave') }}">
                        @csrf
                        <button type="submit">Return to your account</button>
                    </form>
                </div>
            @endif
            <main class="@yield('mainClass', 'page')">
                @yield('content')
            </main>
        </div>
    </div>

    <div class="panelBackdrop" id="panelBackdrop"></div>
    <aside class="panel" id="panel" role="dialog" aria-modal="true" aria-hidden="true"></aside>

    <script src="{{ asset('js/admin-ui.js') }}?v=1"></script>
    @stack('scripts')
</body>
</html>
