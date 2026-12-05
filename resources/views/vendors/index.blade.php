@extends('layouts.settings')

@section('title', 'Settings - Vendors')

@section('settings')
<section class="card">
    <div class="cardHead">
        <h2>Vendors <span class="cardNote">Suppliers for the items in the item list</span></h2>
        <a class="btn" href="{{ route('vendors.create') }}" data-panel="{{ route('vendors.create') }}"><i class="fa-solid fa-plus"></i> Add vendor</a>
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
                        ])));
                    @endphp
                    <tr class="dirRow" data-href="{{ route('vendors.show', $vendor) }}" data-search="{{ $searchText }}" data-segments="{{ $jobs > 0 ? 'used' : 'unused' }}" data-select="{{ $vendor->category_id ?? '' }}">
                        <td>
                            <a class="entity" href="{{ route('vendors.show', $vendor) }}">
                                @include('partials.avatar', ['name' => $vendor->name])
                                <div class="entityText">
                                    <div class="entityName">{{ $vendor->name }}</div>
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
                                    <a href="{{ route('vendors.edit', $vendor) }}" data-panel="{{ route('vendors.edit', $vendor) }}"><i class="fa-solid fa-pen"></i><span>Edit</span></a>
                                    <form method="post" action="{{ route('vendors.destroy', $vendor) }}">
                                        @csrf
                                        <button class="is-danger" type="submit" data-confirm="Delete {{ $vendor->name }}?"><i class="fa-solid fa-trash-can"></i><span>Delete</span></button>
                                    </form>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="empty">No vendors yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="dirEmpty" data-dir-empty hidden>No vendors match this search.</p>
</section>
<p class="infoStrip"><i class="fa-solid fa-circle-info"></i> Planned jobs counts the quotations where this vendor has been assigned to at least one item in planning.</p>
@endsection

@push('scripts')
<script src="{{ asset('js/directory.js') }}?v=1"></script>
@endpush
