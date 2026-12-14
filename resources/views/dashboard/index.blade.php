@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
<div class="pageHead">
    <div>
        <h1>{{ $greeting }}, {{ \Illuminate\Support\Str::of(auth()->user()->name)->before(' ') }}</h1>
        <p class="pageSub">{{ $dateLabel }}</p>
    </div>
    <div class="pageActions">
        @if ($canPlanning)
            <a class="btn secondary" href="{{ route('planning.index') }}"><i class="fa-solid fa-clipboard-list"></i> Planning</a>
        @endif
        @if ($canCreate)
            <a class="btn" href="{{ route('estimate.editor') }}"><i class="fa-solid fa-plus"></i> New quotation</a>
        @endif
    </div>
</div>

@if (session('status'))
    <p class="notice">{{ session('status') }}</p>
@endif

<div class="statGrid">
    @foreach ($tiles as $tile)
        <a class="stat {{ !empty($tile['dark']) ? 'dark' : '' }}" href="{{ $tile['url'] }}">
            <div class="statLabel">{{ $tile['label'] }}</div>
            <div class="statValue">{{ $tile['value'] }}</div>
            <div class="statSub">{{ $tile['sub'] }}</div>
        </a>
    @endforeach
</div>

<section class="card">
    <div class="cardHead">
        <h2>Event calendar</h2>
        <div class="calNav">
            <a class="btn secondary small" href="{{ $calendar['prevUrl'] }}" aria-label="Previous month"><i class="fa-solid fa-chevron-left"></i></a>
            <span class="calMonth">{{ $calendar['label'] }}</span>
            <a class="btn secondary small" href="{{ $calendar['nextUrl'] }}" aria-label="Next month"><i class="fa-solid fa-chevron-right"></i></a>
            @unless ($calendar['isCurrent'])
                <a class="btn secondary small" href="{{ $calendar['todayUrl'] }}">Today</a>
            @endunless
        </div>
    </div>
    @if ($calendar['eventCount'] === 0)
        <p class="listEmpty" style="padding-bottom: 0">No accepted events in {{ $calendar['label'] }}.</p>
    @endif
    <div class="eventCal">
        <div class="eventCalHead">
            @foreach ($calendar['weekdays'] as $weekday)
                <span>{{ $weekday }}</span>
            @endforeach
        </div>
        <div class="eventCalGrid" role="grid" aria-label="{{ $calendar['label'] }}">
            @foreach ($calendar['weeks'] as $week)
                @foreach ($week as $day)
                    <div class="eventDay {{ $day['inMonth'] ? '' : 'is-out' }} {{ $day['isToday'] ? 'is-today' : '' }}" role="gridcell" aria-label="{{ $day['label'] }}">
                        <span class="eventDayNum">{{ $day['day'] }}</span>
                        @foreach ($day['events'] as $event)
                            <a class="eventPill" href="{{ $event['url'] }}" title="{{ $event['title'] }}">{{ $event['company'] }}</a>
                        @endforeach
                        @if ($day['more'] > 0)
                            <span class="eventMore" title="{{ $day['moreTitle'] }}">+{{ $day['more'] }} more</span>
                        @endif
                    </div>
                @endforeach
            @endforeach
        </div>
    </div>
</section>

<div class="dashGrid">
    <div>
        <section class="card">
            <div class="cardHead">
                <h2>Quotations by status</h2>
                <a href="{{ $listUrl }}">Open list</a>
            </div>
            @if ($hasQuotations)
                <div class="barList">
                    @foreach ($bars as $bar)
                        <a class="barRow" href="{{ $bar['url'] }}" style="color: inherit; text-decoration: none;">
                            <span class="barLabel">{{ $bar['label'] }} <small>({{ $bar['count'] }})</small></span>
                            <span class="barTrack">
                                <span class="barFill {{ $bar['key'] === 'accepted' ? 'is-success' : ($bar['key'] === 'rejected' ? 'is-danger' : '') }}" style="width: {{ $bar['percent'] }}%"></span>
                            </span>
                            <span class="barValue">{{ $bar['display'] }}</span>
                        </a>
                    @endforeach
                </div>
            @else
                <p class="listEmpty">No quotations yet.</p>
            @endif
        </section>

    </div>

    <div>
        <section class="card">
            <div class="cardHead">
                <h2>Upcoming events</h2>
                <a href="{{ $upcomingUrl }}">View all</a>
            </div>
            @forelse ($upcoming as $event)
                <a class="listRow" href="{{ $event['url'] }}">
                    <span class="dateChip"><b>{{ $event['day'] }}</b><span>{{ $event['month'] }}</span></span>
                    <span class="grow">
                        <span class="title" style="display:block">{{ $event['company'] }}</span>
                        <span class="sub">{{ $event['when'] }}</span>
                    </span>
                    @if ($canPlanning)
                        @if ($event['planned'])
                            <span class="badge is-success">Planned</span>
                        @elseif ($event['hasPlan'])
                            <span class="badge is-warning">In progress</span>
                        @else
                            <span class="badge">Not started</span>
                        @endif
                    @endif
                </a>
            @empty
                <p class="listEmpty">No accepted events coming up.</p>
            @endforelse
        </section>

        <section class="card">
            <div class="cardHead">
                <h2>Needs attention</h2>
            </div>
            @forelse ($attention as $item)
                <a class="listRow" href="{{ $item['url'] }}">
                    <span class="attnDot {{ $item['tone'] === 'danger' ? 'is-danger' : '' }}"></span>
                    <span class="grow">
                        <span class="title" style="display:block">{{ $item['title'] }}</span>
                        <span class="sub">{{ $item['text'] }}</span>
                    </span>
                </a>
            @empty
                <p class="listEmpty">All clear. Nothing needs attention right now.</p>
            @endforelse
        </section>
    </div>
</div>
@endsection
