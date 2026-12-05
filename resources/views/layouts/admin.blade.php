<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Quotations')</title>
    <link href="{{ asset('css/admin.css') }}?v=2" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
    @stack('head')
</head>
<body>
    @include('partials.version-banner')
    @php
        $account = auth()->user();
        $canUsers = $account->allows('users.manage');
        $canItems = $account->allows('items.manage');
        $canParties = $account->allows('parties.manage');
        $canVendors = $account->allows('vendors.manage');
        $canMaster = $canUsers || $canItems || $canParties || $canVendors;
        $canPlanning = $account->allows('planning.manage');
        $canEstimateList = $account->allows('estimates.list');
        $canEstimateCreate = $account->allows('estimates.create');
        $canEstimate = $canEstimateList || $canEstimateCreate;
        $section = request()->routeIs('users.*', 'items.*', 'categories.*', 'access.*', 'parties.*', 'vendors.*') ? 'master' : 'estimate';
        $estimateUrl = $canEstimateList
            ? ($account->isManager() ? route('estimates.manager') : route('estimates.index'))
            : route('estimate.editor');
        $masterUrl = $canUsers ? route('users.index') : ($canItems ? route('items.index') : ($canParties ? route('parties.index') : route('vendors.index')));
    @endphp
    <header class="topbar">
        <a class="brand" href="{{ route('home') }}">Woan Eight Event</a>
        <nav class="topnav" aria-label="Sections">
            @if ($canMaster)
                <a href="{{ $masterUrl }}" @if ($section === 'master') class="is-current" aria-current="page" @endif>Master</a>
            @endif
            @if ($canMaster && $canEstimate)
                <span class="sectionDot" aria-hidden="true">·</span>
            @endif
            @if ($canEstimate)
                <a href="{{ $estimateUrl }}" @if ($section === 'estimate') class="is-current" aria-current="page" @endif>Transaction</a>
            @endif
        </nav>
        <div class="topuser">
            <span>{{ $account->name }}</span>
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button type="submit">Log out</button>
            </form>
        </div>
    </header>
    <div class="sideDock" id="sideDock">
        <button type="button" class="sideHinge" id="sideHinge" aria-label="Show menu">
            <i class="fa-solid fa-chevron-right"></i>
        </button>
        <aside class="sidebar" id="sidebar">
        @if ($section === 'master' && $canMaster)
            <p class="sideLabel">Master</p>
            @if ($canUsers)
                <a class="sideLink @if (request()->routeIs('users.*')) is-current @endif" href="{{ route('users.index') }}">
                    <i class="fa-solid fa-users"></i>
                    <span>Users</span>
                </a>
            @endif
            @if ($canItems)
                <a class="sideLink @if (request()->routeIs('items.*')) is-current @endif" href="{{ route('items.index') }}">
                    <i class="fa-solid fa-box"></i>
                    <span>Items</span>
                </a>
                <a class="sideLink @if (request()->routeIs('categories.*')) is-current @endif" href="{{ route('categories.index') }}">
                    <i class="fa-solid fa-tags"></i>
                    <span>Item categories</span>
                </a>
            @endif
            @if ($canParties)
                <a class="sideLink @if (request()->routeIs('parties.*')) is-current @endif" href="{{ route('parties.index') }}">
                    <i class="fa-solid fa-building"></i>
                    <span>Party</span>
                </a>
            @endif
            @if ($canVendors)
                <a class="sideLink @if (request()->routeIs('vendors.*')) is-current @endif" href="{{ route('vendors.index') }}">
                    <i class="fa-solid fa-truck"></i>
                    <span>Vendors</span>
                </a>
            @endif
            @if ($canUsers)
                <a class="sideLink @if (request()->routeIs('access.*')) is-current @endif" href="{{ route('access.index') }}">
                    <i class="fa-solid fa-key"></i>
                    <span>Access</span>
                </a>
            @endif
        @else
            <p class="sideLabel">Transaction</p>
            @if ($canEstimateList)
                <a class="sideLink @if (request()->routeIs('estimates.index', 'estimates.manager')) is-current @endif" href="{{ $estimateUrl }}">
                    <i class="fa-solid fa-file-lines"></i>
                    <span>Quotation</span>
                </a>
            @endif
            @if ($canEstimateCreate)
                <a class="sideLink" href="{{ route('estimate.editor') }}">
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
        @endif
        </aside>
    </div>
    <main class="page">
        @yield('content')
    </main>
    <script>
        (function () {
            var dock = document.getElementById('sideDock');
            var hinge = document.getElementById('sideHinge');

            if (!window.matchMedia('(hover: hover)').matches) {
                hinge.addEventListener('click', function () {
                    dock.classList.toggle('is-open');
                });
            }

            document.addEventListener('click', function (event) {
                if (!dock.contains(event.target)) {
                    dock.classList.remove('is-open');
                }
            });

            dock.querySelectorAll('a').forEach(function (link) {
                link.addEventListener('click', function () {
                    dock.classList.remove('is-open');
                });
            });
        })();
    </script>
    @stack('scripts')
</body>
</html>
