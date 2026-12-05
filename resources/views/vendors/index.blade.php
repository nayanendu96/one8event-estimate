@extends('layouts.admin')

@section('title', 'Vendors')

@section('content')
<div class="pageHead">
    <h1>Vendors</h1>
    <a class="btn" href="{{ route('vendors.create') }}">Add vendor</a>
</div>

<p class="lead">Suppliers for the items in the item list.</p>

@if (session('status'))
    <p class="notice">{{ session('status') }}</p>
@endif

@if ($errors->any())
    <p class="formError">{{ $errors->first() }}</p>
@endif

@if ($vendors->isNotEmpty())
    <div class="vendorFilter">
        <input type="search" id="vendorSearch" placeholder="Search name, short name, phone, or contact" autocomplete="off">
        <select id="vendorCategory" aria-label="Vendor category">
            <option value="">All categories</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}">{{ $category->name }}</option>
            @endforeach
        </select>
        <button type="button" class="btn" id="vendorFilterClear" hidden>Clear</button>
        <span class="vendorFilterCount" id="vendorFilterCount">{{ $vendors->count() }} {{ \Illuminate\Support\Str::plural('vendor', $vendors->count()) }}</span>
    </div>
    <p class="empty vendorFilterEmpty" id="vendorFilterEmpty" hidden>No vendors match this search.</p>
@endif

<div class="tableWrap" id="vendorTableWrap">
    <table class="data">
        <thead>
            <tr>
                <th>Vendor name</th>
                <th>Short name</th>
                <th>Category</th>
                <th>Phone</th>
                <th>Credit days</th>
                <th>Rate price</th>
                <th>Contact</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($vendors as $vendor)
                @php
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
                <tr class="vendorRow" data-search="{{ $searchText }}" data-category="{{ $vendor->category_id ?? '' }}">
                    <td>{{ $vendor->name }}</td>
                    <td>{{ $vendor->short_name }}</td>
                    <td>{{ $vendor->category->name ?? '—' }}</td>
                    <td>{{ $vendor->phone ?: '—' }}</td>
                    <td>{{ $vendor->credit_days === null ? '—' : $vendor->credit_days.' days' }}</td>
                    <td>{{ $vendor->rateLabel() ?: '—' }}</td>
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
                    <td>
                        <div class="actions">
                            <a class="btn" href="{{ route('vendors.edit', $vendor) }}">Edit</a>
                            <form class="deleteVendor" method="post" action="{{ route('vendors.destroy', $vendor) }}" data-name="{{ $vendor->name }}">
                                @csrf
                                <button class="btn" type="submit">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="empty">No vendors yet.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        var search = document.getElementById('vendorSearch');
        var category = document.getElementById('vendorCategory');
        var clear = document.getElementById('vendorFilterClear');
        var count = document.getElementById('vendorFilterCount');
        var empty = document.getElementById('vendorFilterEmpty');
        var wrap = document.getElementById('vendorTableWrap');
        var rows = document.querySelectorAll('.vendorRow');

        if (!search || !category) {
            return;
        }

        function applyVendorFilter() {
            var query = search.value.trim().toLowerCase();
            var categoryId = category.value;
            var shown = 0;

            rows.forEach(function (row) {
                var text = (row.getAttribute('data-search') || '').toLowerCase();
                var rowCategory = row.getAttribute('data-category') || '';
                var matchesText = query === '' || text.indexOf(query) !== -1;
                var matchesCategory = categoryId === '' || rowCategory === categoryId;
                var visible = matchesText && matchesCategory;
                row.hidden = !visible;
                if (visible) {
                    shown += 1;
                }
            });

            if (empty) {
                empty.hidden = shown !== 0;
            }
            if (wrap) {
                wrap.hidden = shown === 0;
            }
            if (count) {
                count.textContent = shown + (shown === 1 ? ' vendor' : ' vendors');
            }
            if (clear) {
                clear.hidden = query === '' && categoryId === '';
            }
        }

        search.addEventListener('input', applyVendorFilter);
        category.addEventListener('change', applyVendorFilter);
        if (clear) {
            clear.addEventListener('click', function () {
                search.value = '';
                category.value = '';
                applyVendorFilter();
                search.focus();
            });
        }
    })();

    document.querySelectorAll('.deleteVendor').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!confirm('Delete ' + form.dataset.name + '?')) {
                event.preventDefault();
            }
        });
    });
</script>
@endpush
