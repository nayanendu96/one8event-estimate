@extends('layouts.admin')

@section('title', 'Quotations')

@section('content')
<div class="pageHead">
    <div>
        <h1>Quotations</h1>
        <p class="pageSub">Newest first.</p>
    </div>
    @if (auth()->user()->allows('estimates.create'))
        <a class="btn" href="{{ url('/estimate') }}"><i class="fa-solid fa-plus"></i> New quotation</a>
    @endif
</div>

@if (empty($allEstimates))
    <p class="empty">No quotations saved yet.</p>
@else
    <nav class="tabs" aria-label="Quotation status tabs">
        @foreach (['open', 'accepted', 'rejected'] as $tabKey)
            @php $isTabActive = $activeTab === $tabKey; @endphp
            <a class="{{ $isTabActive ? 'is-active' : '' }}" href="{{ route('estimates.manager', ['tab' => $tabKey]) }}" @if($isTabActive) aria-current="page" @endif>
                {{ estimate_workflow_status_label($tabKey) }}
                <span class="estimatesTabCount" data-tab-count="{{ $tabKey }}">{{ (int) $tabCounts[$tabKey] }}</span>
            </a>
        @endforeach
    </nav>

    @if (empty($estimates))
        <p class="empty">No {{ strtolower(estimate_workflow_status_label($activeTab)) }} quotations.</p>
    @else
    <div class="filterRow">
        @include('estimates.partials.party-filter')
        @if ($activeTab === 'accepted')
            <div class="filterBar acceptedFilterBar" data-today="{{ $todayIst }}">
                <div class="filterPills" role="group" aria-label="Accepted date range">
                    <button type="button" class="acceptedFilterPill" data-range="all" aria-pressed="false">All</button>
                    <button type="button" class="acceptedFilterPill" data-range="upcoming" aria-pressed="false">Next 30 days</button>
                    <button type="button" class="acceptedFilterPill" data-range="this_month" aria-pressed="false">This month</button>
                    <button type="button" class="acceptedFilterPill" data-range="previous_month" aria-pressed="false">Previous month</button>
                    <button type="button" class="acceptedFilterPill" data-range="custom" aria-pressed="false">Custom range</button>
                </div>
                <div class="customRange acceptedCustomRange" hidden>
                    <label>From <input type="date" class="acceptedDateFrom"></label>
                    <label>To <input type="date" class="acceptedDateTo"></label>
                </div>
            </div>
            <p class="empty acceptedFilterEmpty" hidden>No accepted quotations in this date range.</p>
        @endif
    </div>
    <div class="tableWrap estimatesTableWrap">
        <table class="data estimatesTable">
            <thead>
                <tr>
                    <th>Quotation</th>
                    <th>Organisation</th>
                    <th>Created</th>
                    <th><span class="srOnly">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($estimates as $estimate)
                    @php
                        $company = trim((string) $estimate['company_name']);
                        $id = $estimate['id'];
                        $dateValue = $estimate['created_at'] ?? $estimate['updated_at'] ?? '';
                        $viewUrl = route('quotations.show', $id);
                        $quotationNumber = trim((string) ($estimate['quotation_number'] ?? ''));
                        $eventDateYmd = estimate_parse_event_date_ymd(estimate_extract_event_date($estimate['data'] ?? ''));
                    @endphp
                    <tr class="quotationRow" data-view="{{ $viewUrl }}" data-company="{{ $company }}" data-event-date="{{ $eventDateYmd }}">
                        <td><div class="cellMain"><a class="rowLink" href="{{ $viewUrl }}">{{ $quotationNumber !== '' ? $quotationNumber : '—' }}</a></div></td>
                        <td>
                            <div class="orgCell">
                                @if ($company !== '')
                                    @include('partials.avatar', ['name' => $company])
                                @endif
                                <div class="orgCellText"><div class="cellMain">{{ $company !== '' ? $company : '—' }}</div></div>
                            </div>
                        </td>
                        <td class="eventCell">{!! estimate_format_datetime($dateValue) !!}</td>
                        <td class="actionsCell">
                            <div class="rowMenu">
                                <button type="button" class="iconBtn rowMenuBtn" aria-label="Actions" aria-haspopup="true" aria-expanded="false">
                                    <i class="fa-solid fa-ellipsis-vertical"></i>
                                </button>
                                <div class="rowMenuList" hidden>
                                    <a href="{{ $viewUrl }}"><i class="fa-solid fa-up-right-from-square"></i><span>Open</span></a>
                                    <button type="button" class="estimateCopyUrlBtn" data-url="{{ $viewUrl }}">
                                        <i class="fa-solid fa-link estimateIconDefault"></i>
                                        <i class="fa-solid fa-check estimateIconCheck"></i>
                                        <span>Copy URL</span>
                                    </button>
                                    @if (auth()->user()->allows('estimates.copy'))
                                    <form method="post" action="{{ route('estimates.copy', $id) }}">
                                        @csrf
                                        <input type="hidden" name="redirect" value="manager">
                                        <button type="submit"><i class="fa-solid fa-copy"></i><span>Copy quotation</span></button>
                                    </form>
                                    @endif
                                </div>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
@endif
@endsection

@push('scripts')
<script>
    window.estimateListConfig = {
        tab: @json($activeTab),
        range: @json(request('range', 'all')),
        parties: @json($parties ?? [])
    };
</script>
<script src="{{ asset('js/admin-estimates.js') }}?v=5"></script>
<script>
    document.querySelectorAll('.quotationRow').forEach(function (row) {
        row.addEventListener('click', function (event) {
            if (event.target.closest('a, button, input, select, textarea, form, label, .rowMenu')) {
                return;
            }
            window.location = row.dataset.view;
        });
    });
</script>
@endpush
