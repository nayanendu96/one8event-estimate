@extends('layouts.admin')

@section('title', 'Planning')

@section('content')
@php
    $money = fn ($amount) => number_format((float) $amount, 2, '.', ',');
@endphp
@php
    $activeFilter = $filter ?? 'all';
    $filterLabels = [
        'all' => 'All accepted',
        'pending' => 'Planning pending',
    ];
@endphp
<div class="pageHead">
    <h1>Planning</h1>
</div>
<p class="lead">Accepted quotations. Planning is complete when every item has a vendor.</p>

@if ($errors->any())
    <p class="formError">{{ $errors->first() }}</p>
@endif

<div class="filterRow">
    <div class="filterBar">
        <div class="filterPills" role="group" aria-label="Planning filters">
            @foreach ($filterLabels as $key => $label)
                @php $isActive = $activeFilter === $key; @endphp
                <a class="acceptedFilterPill {{ $isActive ? 'is-active' : '' }}" href="{{ route('planning.index', $key === 'all' ? [] : ['filter' => $key]) }}" @if ($isActive) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </div>
    </div>
</div>

@if ($rows === [])
    <p class="empty">
        @if ($activeFilter === 'pending')
            No upcoming events waiting on a vendor.
        @else
            No accepted quotations.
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
                    <tr>
                        <td>{{ $row['company'] }}</td>
                        <td>{!! $row['event'] !== '' ? $row['event'] : '—' !!}</td>
                        <td>
                            @if (!$row['plan'])
                                <span class="badge">Not started</span>
                            @elseif ($row['figures']['planned'])
                                <span class="badge is-yes">Planned</span>
                            @else
                                <span class="badge is-no">In progress</span>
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
