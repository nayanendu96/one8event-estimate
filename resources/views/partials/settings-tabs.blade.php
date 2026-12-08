@php
    $settingsUser = auth()->user();
    $settingsTabs = [
        ['label' => 'Team', 'route' => 'users.index', 'match' => ['users.*'], 'can' => 'users.manage'],
        ['label' => 'Roles and access', 'route' => 'access.index', 'match' => ['access.*'], 'can' => 'users.manage'],
        ['label' => 'Sign-in (Google)', 'route' => 'settings.login', 'match' => ['settings.login*'], 'can' => 'users.manage'],
        ['label' => 'Parties', 'route' => 'parties.index', 'match' => ['parties.*'], 'any' => \App\Support\Access::actions('parties')],
        ['label' => 'Vendors', 'route' => 'vendors.index', 'match' => ['vendors.*'], 'any' => array_merge(\App\Support\Access::actions('vendors'), ['vendors.global_add', 'vendors.global_edit', 'vendors.global_update', 'vendors.global_delete'])],
        ['label' => 'Items', 'route' => 'items.index', 'match' => ['items.*'], 'any' => \App\Support\Access::actions('items')],
        ['label' => 'Item categories', 'route' => 'categories.index', 'match' => ['categories.*'], 'any' => \App\Support\Access::actions('categories')],
    ];
@endphp
<nav class="tabs" aria-label="Settings sections">
    @foreach ($settingsTabs as $tab)
        @if ($settingsUser->allowsAny($tab['any'] ?? [$tab['can']]))
            @php $tabActive = request()->routeIs(...$tab['match']); @endphp
            <a class="{{ $tabActive ? 'is-active' : '' }}" href="{{ route($tab['route']) }}" @if ($tabActive) aria-current="page" @endif>{{ $tab['label'] }}</a>
        @endif
    @endforeach
</nav>
