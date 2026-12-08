@extends('layouts.admin')

@section('title', $party->business_name)

@section('content')
@php
    $firstContact = $party->contacts->first();
    $phoneForCall = $firstContact?->phone;
    $money = fn ($amount) => '₹'.number_format((float) $amount, 0, '.', ',');
@endphp
<p class="crumbs"><a href="{{ route('parties.index') }}">Parties</a> / <strong>{{ $party->business_name }}</strong></p>

@if (session('status'))
    <p class="notice">{{ session('status') }}</p>
@endif

<div class="profileGrid">
    <div>
        <section class="card profileCard">
            @include('partials.avatar', ['name' => $party->business_name, 'size' => 'lg'])
            <h2>{{ $party->business_name }}</h2>
            <div class="profileSub">{{ $party->business_shortname }}</div>
            <div class="badgeRow">
                @if ($party->state)
                    <span class="badge is-info">{{ $party->state }}</span>
                @endif
                <span class="badge {{ $party->gstin ? 'is-success' : '' }}">{{ $party->gstin ? 'GST registered' : 'No GSTIN' }}</span>
            </div>
            <div class="quickActions">
                @if ($phoneForCall)
                    <a class="quickAction" href="tel:{{ preg_replace('/[^0-9+]/', '', $phoneForCall) }}"><i class="fa-solid fa-phone"></i>Call</a>
                @endif
                @if (auth()->user()->allowsAny(['parties.edit', 'parties.update']))
                    <a class="quickAction" href="{{ route('parties.edit', $party) }}" data-panel="{{ route('parties.edit', $party) }}"><i class="fa-solid fa-pen"></i>Edit</a>
                @endif
                @if (auth()->user()->allows('estimates.create'))
                    <a class="quickAction" href="{{ route('estimate.editor') }}"><i class="fa-solid fa-file-circle-plus"></i>Quotation</a>
                @endif
            </div>
        </section>

        <section class="card">
            <div class="cardHead"><h2>About</h2></div>
            <dl class="aboutList">
                <div class="aboutRow"><dt>Business</dt><dd>{{ $party->business_name }}</dd></div>
                <div class="aboutRow"><dt>Short name</dt><dd>{{ $party->business_shortname }}</dd></div>
                <div class="aboutRow"><dt>GSTIN</dt><dd>{{ $party->gstin ?: '—' }}</dd></div>
                <div class="aboutRow"><dt>State</dt><dd>{{ $party->state ?: '—' }}</dd></div>
                <div class="aboutRow"><dt>GST address</dt><dd>{{ $party->gst_address ?: '—' }}</dd></div>
                <div class="aboutRow"><dt>Address</dt><dd>{{ $party->current_address ?: '—' }}</dd></div>
                <div class="aboutRow">
                    <dt>Contacts</dt>
                    <dd>
                        @forelse ($party->contacts as $contact)
                            <div>{{ $contact->name }} @if ($contact->phone)<span class="muted">{{ $contact->phone }}</span>@endif</div>
                        @empty
                            —
                        @endforelse
                    </dd>
                </div>
            </dl>
        </section>
    </div>

    <div>
        <section class="card">
            <div class="cardHead">
                <h2>Work history</h2>
                <span class="cardNote">{{ $quotationTotal }} {{ $quotationTotal === 1 ? 'quotation' : 'quotations' }}</span>
            </div>
            <div style="padding: 12px 18px 0">
                <div class="filterPills" id="timelineTabs" role="group" aria-label="History filter">
                    <button type="button" class="is-active" data-filter="all">All</button>
                    <button type="button" data-filter="quotation">Quotations</button>
                    <button type="button" data-filter="planning">Planning</button>
                </div>
            </div>
            @if ($timeline === [])
                <p class="listEmpty">No quotations have been made for this party yet.</p>
            @else
                <ul class="timeline" id="timelineList">
                    @foreach ($timeline as $entry)
                        <li class="timelineItem" data-type="{{ $entry['type'] }}">
                            <span class="tlDot {{ $entry['tone'] ? 'is-'.$entry['tone'] : '' }}"><i class="fa-solid {{ $entry['icon'] }}"></i></span>
                            <div class="tlBody">
                                <div class="tlRow">
                                    <div class="tlTitle">
                                        @if ($entry['url'])
                                            <a href="{{ $entry['url'] }}">{{ $entry['title'] }}</a>
                                        @else
                                            {{ $entry['title'] }}
                                        @endif
                                    </div>
                                    @if ($entry['amount'])
                                        <div class="tlAmount">{{ $entry['amount'] }}</div>
                                    @endif
                                </div>
                                <div class="tlMeta">{{ $entry['meta'] }} · {{ $entry['when'] }}</div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <div>
        <section class="card">
            <div class="cardHead"><h2>Quotations</h2></div>
            <div class="miniStats">
                <div class="miniStat"><div class="k">Open</div><div class="v">{{ $counts['open'] }}</div></div>
                <div class="miniStat"><div class="k">Accepted</div><div class="v">{{ $counts['accepted'] }}</div></div>
                <div class="miniStat"><div class="k">Rejected</div><div class="v">{{ $counts['rejected'] }}</div></div>
                @if ($canRates)
                    <div class="miniStat"><div class="k">Accepted value</div><div class="v">{{ $money($values['accepted']) }}</div></div>
                    <div class="miniStat wide"><div class="k">Open pipeline</div><div class="v">{{ $money($values['open']) }}</div></div>
                @endif
            </div>
        </section>

        <section class="card">
            <div class="cardHead"><h2>Upcoming events</h2></div>
            @forelse ($upcoming as $event)
                <a class="listRow" @if ($event['url']) href="{{ $event['url'] }}" @endif>
                    <span class="grow">
                        <span class="title" style="display:block">{{ $event['date'] }}</span>
                        <span class="sub">{{ $event['number'] !== '' ? $event['number'] : 'Quotation' }}</span>
                    </span>
                </a>
            @empty
                <p class="listEmpty">No accepted events coming up.</p>
            @endforelse
        </section>

        <section class="card">
            <div class="cardHead"><h2>Contacts</h2></div>
            @forelse ($party->contacts as $contact)
                <div class="listRow">
                    @include('partials.avatar', ['name' => $contact->name])
                    <span class="grow">
                        <span class="title" style="display:block">{{ $contact->name }}</span>
                        <span class="sub">{{ $contact->phone ?: 'No phone' }}</span>
                    </span>
                </div>
            @empty
                <p class="listEmpty">No contact people added.</p>
            @endforelse
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        var tabs = document.getElementById('timelineTabs');
        var list = document.getElementById('timelineList');

        if (!tabs || !list) {
            return;
        }

        tabs.addEventListener('click', function (event) {
            var button = event.target.closest('button[data-filter]');

            if (!button) {
                return;
            }

            tabs.querySelectorAll('button').forEach(function (other) {
                other.classList.toggle('is-active', other === button);
            });

            list.querySelectorAll('.timelineItem').forEach(function (item) {
                item.hidden = button.dataset.filter !== 'all' && item.dataset.type !== button.dataset.filter;
            });
        });
    })();
</script>
@endpush
