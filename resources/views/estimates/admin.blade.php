@extends('layouts.admin')

@section('title', 'Quotations')

@section('content')
@php
    $canRates = auth()->user()->allows('estimates.rates');
    $canStatus = auth()->user()->allows('estimates.status');
    $canLock = auth()->user()->allows('estimates.lock');
    $canDelete = auth()->user()->allows('estimates.delete');
    $canCopy = auth()->user()->allows('estimates.copy');
    $canPlanning = auth()->user()->allows('planning.manage');
@endphp
<div class="pageHead">
    <div>
        <h1>Quotations</h1>
        <p class="pageSub">Track every quotation from open to accepted.</p>
    </div>
    @if (auth()->user()->allows('estimates.create'))
        <a class="btn" href="{{ url('/estimate') }}"><i class="fa-solid fa-plus"></i> New quotation</a>
    @endif
</div>

@if (empty($allEstimates))
    <p class="empty">No quotations saved yet.</p>
@else
    <div class="statGrid">
        @foreach (['open' => 'Open', 'accepted' => 'Accepted', 'rejected' => 'Rejected'] as $statKey => $statLabel)
            <a class="stat {{ $statKey === 'open' ? 'dark' : '' }}" href="{{ route('estimates.index', ['tab' => $statKey]) }}">
                <div class="statLabel">{{ $statLabel }} quotations</div>
                <div class="statValue estimatesTabCount" data-tab-count="{{ $statKey }}">{{ (int) $tabCounts[$statKey] }}</div>
            </a>
        @endforeach
    </div>

    <nav class="tabs" aria-label="Quotation status tabs">
        @foreach (['open', 'accepted', 'rejected'] as $tabKey)
            @php $isTabActive = $activeTab === $tabKey; @endphp
            <a class="{{ $isTabActive ? 'is-active' : '' }}" href="{{ route('estimates.index', ['tab' => $tabKey]) }}" @if($isTabActive) aria-current="page" @endif>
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
                <div>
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
                @if ($canRates)
                    <div class="totalLine">Amount total: <span class="acceptedAmountTotal">{{ number_format($acceptedAmountTotal, 0, '.', ',') }}</span></div>
                @endif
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
                        <th>Event date</th>
                        @if ($canRates)
                        <th class="num">Amount</th>
                        @endif
                        <th>Status</th>
                        <th><span class="srOnly">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($estimates as $estimate)
                        @php
                            $company = trim((string) $estimate['company_name']);
                            $projectOwner = estimate_extract_project_owner($estimate['data'] ?? '');
                            $listPhone = trim((string) ($estimate['list_phone'] ?? ''));
                            $grandTotal = (float) $estimate['grand_total'];
                            $isLocked = (int) $estimate['is_locked'] === 1;
                            $workflowStatus = estimate_workflow_status_normalize($estimate['workflow_status'] ?? 'open');
                            $id = $estimate['id'];
                            $eventDateRaw = estimate_extract_event_date($estimate['data'] ?? '');
                            $eventDateYmd = estimate_parse_event_date_ymd($eventDateRaw);
                            $eventDateDisplay = estimate_format_event_date($eventDateRaw);
                            $viewUrl = route('quotations.show', $id);
                            $shareUrl = $viewUrl;
                            $quotationNumber = trim((string) ($estimate['quotation_number'] ?? ''));
                        @endphp
                        <tr class="quotationRow" data-view="{{ $viewUrl }}" data-company="{{ $company }}" data-workflow-status="{{ $workflowStatus }}" data-event-date="{{ $eventDateYmd }}" data-grand-total="{{ $grandTotal }}">
                            <td>
                                <div class="cellMain">
                                    <a class="rowLink" href="{{ $viewUrl }}">{{ $quotationNumber !== '' ? $quotationNumber : '—' }}</a>
                                    @if ($isLocked)
                                        <span class="lockMark" title="Locked" aria-label="Locked"><i class="fa-solid fa-lock"></i></span>
                                    @endif
                                </div>
                                <div class="cellSub">Updated {!! estimate_format_datetime($estimate['updated_at']) !!}</div>
                            </td>
                            <td>
                                <div class="orgCell">
                                    @if ($company !== '')
                                        @include('partials.avatar', ['name' => $company])
                                    @endif
                                    <div class="orgCellText">
                                        <div class="cellMain">{{ $company !== '' ? $company : '—' }}</div>
                                        @if ($projectOwner !== '' || $listPhone !== '')
                                            <div class="cellSub contactLine">
                                                @if ($projectOwner !== '')<span><i class="fa-regular fa-user"></i>{{ $projectOwner }}</span>@endif
                                                @if ($listPhone !== '')<span><i class="fa-solid fa-phone"></i>{{ $listPhone }}</span>@endif
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="eventCell">{!! $eventDateDisplay !== '' ? $eventDateDisplay : '—' !!}</td>
                            @if ($canRates)
                            <td class="num">{{ number_format($grandTotal, 0, '.', ',') }}</td>
                            @endif
                            <td class="statusCell">
                                @if (!$canStatus)
                                    <span class="badge {{ $workflowStatus === 'accepted' ? 'is-success' : ($workflowStatus === 'rejected' ? 'is-danger' : 'is-accent') }}">{{ estimate_workflow_status_label($workflowStatus) }}</span>
                                @else
                                <div class="pills estimateWorkflowToggle" data-id="{{ $id }}" role="group" aria-label="Quotation status">
                                    @foreach (['open', 'accepted', 'rejected'] as $statusOption)
                                        @php $isActive = $workflowStatus === $statusOption; @endphp
                                        <button type="button" class="estimateWorkflowPill {{ $isActive ? 'is-active' : '' }}" data-status="{{ $statusOption }}" aria-pressed="{{ $isActive ? 'true' : 'false' }}">{{ estimate_workflow_status_label($statusOption) }}</button>
                                    @endforeach
                                </div>
                                @endif
                            </td>
                            <td class="actionsCell">
                                <div class="rowMenu">
                                    <button type="button" class="iconBtn rowMenuBtn" aria-label="Actions" aria-haspopup="true" aria-expanded="false">
                                        <i class="fa-solid fa-ellipsis-vertical"></i>
                                    </button>
                                    <div class="rowMenuList" hidden>
                                        @if ($activeTab === 'accepted' && $canPlanning)
                                            <form method="post" action="{{ route('planning.start', $id) }}">
                                                @csrf
                                                <button type="submit"><i class="fa-solid fa-clipboard-list"></i><span>Planning</span></button>
                                            </form>
                                        @endif
                                        <a href="{{ $viewUrl }}"><i class="fa-solid fa-up-right-from-square"></i><span>Open</span></a>
                                        <button type="button" class="estimateCopyUrlBtn" data-url="{{ $shareUrl }}">
                                            <i class="fa-solid fa-link estimateIconDefault"></i>
                                            <i class="fa-solid fa-check estimateIconCheck"></i>
                                            <span>Copy URL</span>
                                        </button>
                                        @if ($canCopy)
                                        <form method="post" action="{{ route('estimates.copy', $id) }}">
                                            @csrf
                                            <button type="submit"><i class="fa-solid fa-copy"></i><span>Copy quotation</span></button>
                                        </form>
                                        @endif
                                        @if ($canLock && $isLocked)
                                            <form method="post" action="{{ route('estimates.lock', $id) }}">
                                                @csrf
                                                <input type="hidden" name="locked" value="0">
                                                <input type="hidden" name="redirect" value="list">
                                                <input type="hidden" name="tab" value="{{ $activeTab }}">
                                                <button type="submit"><i class="fa-solid fa-lock-open"></i><span>Unlock</span></button>
                                            </form>
                                        @elseif ($canLock)
                                            <form method="post" action="{{ route('estimates.lock', $id) }}">
                                                @csrf
                                                <input type="hidden" name="locked" value="1">
                                                <input type="hidden" name="redirect" value="list">
                                                <input type="hidden" name="tab" value="{{ $activeTab }}">
                                                <button type="submit"><i class="fa-solid fa-lock"></i><span>Lock</span></button>
                                            </form>
                                        @endif
                                        @if ($canDelete && !$isLocked)
                                            <form method="post" action="{{ route('estimates.delete', $id) }}" onsubmit="return confirm('Hide this quotation from the list?');">
                                                @csrf
                                                <input type="hidden" name="redirect" value="list">
                                                <input type="hidden" name="tab" value="{{ $activeTab }}">
                                                <button type="submit"><i class="fa-solid fa-trash-can"></i><span>Delete</span></button>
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
        csrf: @json(csrf_token()),
        statusUrl: @json(route('api.estimates.status')),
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
