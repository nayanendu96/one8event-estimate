@extends('layouts.settings')

@section('title', 'Settings - Vendors')

@section('settings')
@php
    $activeScope = $scope ?? 'all';
    $canAddVendor = auth()->user()->allows('vendors.add');
    $canSyncVendors = auth()->user()->allowsAny(['vendors.global_add', 'vendors.global_update']);
    $canOpenLocal = auth()->user()->allowsAny(['vendors.edit', 'vendors.update']);
    $canOpenGlobal = auth()->user()->allowsAny(['vendors.global_edit', 'vendors.global_update']);
    $canDeleteLocal = auth()->user()->allows('vendors.delete');
    $canDeleteGlobal = auth()->user()->allows('vendors.global_delete');
@endphp
<section class="card">
    <div class="cardHead">
        <h2>Vendors <span class="cardNote">Suppliers for the items in the item list</span></h2>
        <div class="pageActions">
            @if ($canSyncVendors)
            <form method="post" action="{{ route('vendors.sync-sheet') }}">
                @csrf
                <button class="btn secondary" type="submit"><i class="fa-solid fa-cloud-arrow-down"></i> Sync from Google Sheet</button>
            </form>
            @endif
            @if ($canAddVendor)
                <a class="btn" href="{{ route('vendors.create') }}" data-panel="{{ route('vendors.create') }}"><i class="fa-solid fa-plus"></i> Add vendor</a>
            @endif
        </div>
    </div>

    @if (session('status'))
        <p class="notice">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <p class="formError">{{ $errors->first() }}</p>
    @endif

    <div class="filterRow" style="margin-bottom:12px">
        <div class="filterBar">
            <div class="filterPills" role="group" aria-label="Vendor scope">
                @foreach (['all' => 'All', 'local' => 'Local', 'global' => 'Global'] as $key => $label)
                    @php $isActive = $activeScope === $key; @endphp
                    <a class="acceptedFilterPill {{ $isActive ? 'is-active' : '' }}" href="{{ route('vendors.index', $key === 'all' ? [] : ['scope' => $key]) }}" @if ($isActive) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </div>
            @if ($sheetLastSync)
                <div class="muted" style="font-size:12.5px">Last sheet sync: {{ $sheetLastSync }}</div>
            @endif
        </div>
    </div>

    <div class="dirToolbar" data-directory data-noun-one="vendor" data-noun-many="vendors">
        <div class="searchBox">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="search" data-dir-search placeholder="Search name, short name, phone or contact" autocomplete="off">
        </div>
        <div class="filterPills" role="group" aria-label="Quick filter">
            <button type="button" class="is-active" data-dir-segment="all">All</button>
            <button type="button" data-dir-segment="used">Used in plans</button>
            <button type="button" data-dir-segment="unused">Not used yet</button>
        </div>
        <select data-dir-select aria-label="Vendor category">
            <option value="">All categories</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}">{{ $category->name }}</option>
            @endforeach
        </select>
        <span class="dirCount" data-dir-count>{{ $vendors->count() }} {{ \Illuminate\Support\Str::plural('vendor', $vendors->count()) }}</span>
    </div>

    <div class="tableWrap" data-dir-table>
        <table class="data">
            <thead>
                <tr>
                    <th>Vendor</th>
                    <th>Category</th>
                    <th class="num">Rate price</th>
                    <th>Credit days</th>
                    <th>Contact</th>
                    <th class="num">Planned jobs</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($vendors as $vendor)
                    @php
                        $jobs = (int) ($usage->get($vendor->id)->jobs ?? 0);
                        $searchText = trim(implode(' ', array_filter([
                            $vendor->name,
                            $vendor->short_name,
                            $vendor->category->name ?? '',
                            $vendor->phone,
                            $vendor->contact_name,
                            $vendor->contact_phone,
                            $vendor->note,
                            $vendor->rateLabel(),
                            $vendor->is_global ? 'global' : 'local',
                        ])));
                    @endphp
                    <tr class="dirRow" data-href="{{ route('vendors.show', $vendor) }}" data-search="{{ $searchText }}" data-segments="{{ $jobs > 0 ? 'used' : 'unused' }}" data-select="{{ $vendor->category_id ?? '' }}">
                        <td>
                            <a class="entity" href="{{ route('vendors.show', $vendor) }}">
                                @include('partials.avatar', ['name' => $vendor->name])
                                <div class="entityText">
                                    <div class="entityName">
                                        {{ $vendor->name }}
                                        @if ($vendor->is_global)
                                            <span class="badge is-info">Global</span>
                                        @endif
                                    </div>
                                    <div class="entitySub">{{ $vendor->short_name }}@if ($vendor->phone) · {{ $vendor->phone }}@endif</div>
                                </div>
                            </a>
                        </td>
                        <td>
                            @if ($vendor->category)
                                <span class="badge is-accent">{{ $vendor->category->name }}</span>
                            @else
                                —
                            @endif
                        </td>
                        <td class="num">{{ $vendor->rateLabel() ?: '—' }}</td>
                        <td>{{ $vendor->credit_days === null ? '—' : $vendor->credit_days.' days' }}</td>
                        <td>
                            @if ($vendor->contact_name)
                                {{ $vendor->contact_name }}
                                @if ($vendor->contact_phone)
                                    <span class="muted">{{ $vendor->contact_phone }}</span>
                                @endif
                            @else
                                —
                            @endif
                        </td>
                        <td class="num">{{ $jobs ?: '—' }}</td>
                        <td class="actionsCell">
                            <div class="rowMenu">
                                <button type="button" class="iconBtn rowMenuBtn" aria-label="Actions" aria-haspopup="true" aria-expanded="false">
                                    <i class="fa-solid fa-ellipsis-vertical"></i>
                                </button>
                                <div class="rowMenuList" hidden>
                                    <a href="{{ route('vendors.show', $vendor) }}"><i class="fa-solid fa-id-card"></i><span>View profile</span></a>
                                    @if ($vendor->is_global ? $canOpenGlobal : $canOpenLocal)
                                        <a href="{{ route('vendors.edit', $vendor) }}" data-panel="{{ route('vendors.edit', $vendor) }}"><i class="fa-solid fa-pen"></i><span>Edit</span></a>
                                    @endif
                                    @if ($vendor->is_global ? $canDeleteGlobal : $canDeleteLocal)
                                    <form method="post" action="{{ route('vendors.destroy', $vendor) }}">
                                        @csrf
                                        <button class="is-danger" type="submit" data-confirm="Delete {{ $vendor->name }}?"><i class="fa-solid fa-trash-can"></i><span>Delete</span></button>
                                    </form>
                                    @endif
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="empty">
                            @if ($activeScope === 'global')
                                No global vendors yet. Sync from the Google Form sheet.
                            @elseif ($activeScope === 'local')
                                No local vendors yet.
                            @else
                                No vendors yet.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="dirEmpty" data-dir-empty hidden>No vendors match this search.</p>
</section>
<p class="infoStrip"><i class="fa-solid fa-circle-info"></i> Local vendors are used in planning. Global vendors come from the partnership Google Form and stay out of planning for later R&amp;D. The form sheet sends new vendors to this site on its own. No server cron is required.</p>
@endsection

@push('scripts')
<script src="{{ asset('js/directory.js') }}?v=1"></script>
@endpush
