@php
    $settingsUser = auth()->user();
    $settingsTabs = [
        ['label' => 'Team', 'route' => 'users.index', 'match' => ['users.*'], 'can' => 'users.manage'],
        ['label' => 'Roles and access', 'route' => 'access.index', 'match' => ['access.*'], 'can' => 'users.manage'],
        ['label' => 'Sign-in (Google)', 'route' => 'settings.login', 'match' => ['settings.login*'], 'can' => 'users.manage'],
        ['label' => 'Parties', 'route' => 'parties.index', 'match' => ['parties.*'], 'can' => 'parties.manage'],
        ['label' => 'Vendors', 'route' => 'vendors.index', 'match' => ['vendors.*'], 'can' => 'vendors.manage'],
        ['label' => 'Items', 'route' => 'items.index', 'match' => ['items.*'], 'can' => 'items.manage'],
        ['label' => 'Item categories', 'route' => 'categories.index', 'match' => ['categories.*'], 'can' => 'items.manage'],
    ];
@endphp
<nav class="tabs" aria-label="Settings sections">
    @foreach ($settingsTabs as $tab)
        @if ($settingsUser->allows($tab['can']))
            @php $tabActive = request()->routeIs(...$tab['match']); @endphp
            <a class="{{ $tabActive ? 'is-active' : '' }}" href="{{ route($tab['route']) }}" @if ($tabActive) aria-current="page" @endif>{{ $tab['label'] }}</a>
        @endif
    @endforeach
</nav>
