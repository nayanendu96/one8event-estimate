@extends('layouts.admin')

@section('title', 'Planning')

@section('content')
@php
    $money = fn ($amount) => number_format((float) $amount, 2, '.', ',');
    $activeFilter = $filter ?? 'new';
    $counts = $counts ?? ['new' => 0, 'progress' => 0, 'completed' => 0];
    $filterLabels = [
        'new' => 'New',
        'progress' => 'In progress',
        'completed' => 'Completed',
    ];
@endphp
<div class="pageHead">
    <h1>Planning</h1>
</div>
<p class="lead">Accepted quotations. A plan is complete when every item has a vendor, or when you mark an old quotation complete without planning it.</p>

@if (session('status'))
    <p class="notice">{{ session('status') }}</p>
@endif

@if ($errors->any())
    <p class="formError">{{ $errors->first() }}</p>
@endif

<div class="filterRow">
    <div class="filterBar">
        <div class="filterPills" role="group" aria-label="Planning stages">
            @foreach ($filterLabels as $key => $label)
                @php $isActive = $activeFilter === $key; @endphp
                <a class="acceptedFilterPill {{ $isActive ? 'is-active' : '' }}" href="{{ route('planning.index', ['filter' => $key]) }}" @if ($isActive) aria-current="page" @endif>{{ $label }} ({{ $counts[$key] }})</a>
            @endforeach
        </div>
    </div>
</div>

@if ($rows === [])
    <p class="empty">
        @if ($activeFilter === 'progress')
            Nothing is in progress.
        @elseif ($activeFilter === 'completed')
            No completed planning yet.
        @else
            No quotations are waiting to be planned.
        @endif
    </p>
@else
    <div class="tableWrap">
        <table class="data">
            <thead>
                <tr>
                    <th>Company</th>
                    <th>Event date</th>
                    <th>Planning</th>
                    <th class="num">Vendor cost</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    @php
                        $marked = (bool) ($row['figures']['marked_complete'] ?? false);
                        $vendorsAssigned = (bool) ($row['figures']['vendors_assigned'] ?? false);
                    @endphp
                    <tr>
                        <td>{{ $row['company'] }}</td>
                        <td>{!! $row['event'] !== '' ? $row['event'] : '—' !!}</td>
                        <td>
                            @if ($row['stage'] === 'completed' && $marked && !$vendorsAssigned)
                                <span class="badge is-yes">Closed</span>
                            @elseif ($row['stage'] === 'completed')
                                <span class="badge is-yes">Completed</span>
                            @elseif ($row['stage'] === 'progress')
                                <span class="badge is-no">In progress</span>
                            @else
                                <span class="badge">New</span>
                            @endif
                        </td>
                        <td class="num">{{ $row['figures'] ? $money($row['figures']['vendor_cost']) : '—' }}</td>
                        <td>
                            <div class="actions">
                                @if ($row['plan'])
                                    <a class="btn secondary small" href="{{ route('planning.show', $row['plan']) }}">Open</a>
                                @else
                                    <form method="post" action="{{ route('planning.start', $row['id']) }}">
                                        @csrf
                                        <button class="btn small" type="submit">Start planning</button>
                                    </form>
                                @endif
                                @if ($row['stage'] !== 'completed')
                                    <form method="post" action="{{ route('planning.complete', $row['id']) }}">
                                        @csrf
                                        <button class="btn secondary small" type="submit" data-confirm="Mark {{ $row['company'] }} complete without planning it?">Mark complete</button>
                                    </form>
                                @elseif ($marked && !$vendorsAssigned)
                                    <form method="post" action="{{ route('planning.reopen', $row['plan']) }}">
                                        @csrf
                                        <button class="btn secondary small" type="submit">Reopen</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif

@if ($kept !== [])
    <h2 class="sectionTitle">Kept plans</h2>
    <p class="muted">These quotations are no longer accepted. The plan is kept.</p>
    <div class="tableWrap">
        <table class="data">
            <thead>
                <tr>
                    <th>Company</th>
                    <th>Event date</th>
                    <th>Quotation</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($kept as $row)
                    <tr>
                        <td>{{ $row['company'] }}</td>
                        <td>{!! $row['event'] !== '' ? $row['event'] : '—' !!}</td>
                        <td>{{ $row['status'] }}</td>
                        <td><a class="btn secondary small" href="{{ route('planning.show', $row['plan']) }}">Open</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
@endsection
