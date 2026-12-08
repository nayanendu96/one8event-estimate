@extends('layouts.admin')

@section('title', $vendor->name)

@section('content')
@php
    $money = fn ($amount) => '₹'.number_format((float) $amount, 0, '.', ',');
    $paidPercent = $billed > 0 ? min(100, round($paid / $billed * 100)) : 0;
    $canEditVendor = $vendor->is_global
        ? auth()->user()->allowsAny(['vendors.global_edit', 'vendors.global_update'])
        : auth()->user()->allowsAny(['vendors.edit', 'vendors.update']);
@endphp
<p class="crumbs"><a href="{{ route('vendors.index') }}">Vendors</a> / <strong>{{ $vendor->name }}</strong></p>

@if (session('status'))
    <p class="notice">{{ session('status') }}</p>
@endif

<div class="profileGrid">
    <div>
        <section class="card profileCard">
            @include('partials.avatar', ['name' => $vendor->name, 'size' => 'lg'])
            <h2>{{ $vendor->name }}</h2>
            <div class="profileSub">{{ $vendor->short_name }}</div>
            <div class="badgeRow">
                @if ($vendor->is_global)
                    <span class="badge is-info">Global</span>
                @endif
                @if ($vendor->category)
                    <span class="badge is-accent">{{ $vendor->category->name }}</span>
                @endif
                @if ($vendor->credit_days !== null)
                    <span class="badge">{{ $vendor->credit_days }} days credit</span>
                @endif
                @if ($vendor->rateLabel())
                    <span class="badge is-info">{{ $vendor->rateLabel() }}</span>
                @endif
            </div>
            <div class="quickActions">
                @if ($vendor->phone)
                    <a class="quickAction" href="tel:{{ preg_replace('/[^0-9+]/', '', $vendor->phone) }}"><i class="fa-solid fa-phone"></i>Call</a>
                @endif
                @if ($canEditVendor)
                    <a class="quickAction" href="{{ route('vendors.edit', $vendor) }}" data-panel="{{ route('vendors.edit', $vendor) }}"><i class="fa-solid fa-pen"></i>Edit</a>
                @endif
            </div>
        </section>

        <section class="card">
            <div class="cardHead"><h2>About</h2></div>
            <dl class="aboutList">
                <div class="aboutRow"><dt>Phone</dt><dd>{{ $vendor->phone ?: '—' }}</dd></div>
                <div class="aboutRow"><dt>Category</dt><dd>{{ $vendor->category->name ?? '—' }}</dd></div>
                <div class="aboutRow"><dt>Credit days</dt><dd>{{ $vendor->credit_days === null ? '—' : $vendor->credit_days }}</dd></div>
                <div class="aboutRow"><dt>Rate price</dt><dd>{{ $vendor->rateLabel() ?: '—' }}</dd></div>
                <div class="aboutRow"><dt>Contact</dt><dd>{{ $vendor->contact_name ?: '—' }} @if ($vendor->contact_phone)<span class="muted">{{ $vendor->contact_phone }}</span>@endif</dd></div>
                <div class="aboutRow"><dt>GSTIN</dt><dd>{{ $vendor->gstin ?: '—' }}</dd></div>
                <div class="aboutRow"><dt>State</dt><dd>{{ $vendor->state ?: '—' }}</dd></div>
                <div class="aboutRow"><dt>GST address</dt><dd>{{ $vendor->gst_address ?: '—' }}</dd></div>
                <div class="aboutRow"><dt>Bank</dt><dd>{{ $vendor->bank_name ?: '—' }}@if ($vendor->branch), {{ $vendor->branch }}@endif</dd></div>
                <div class="aboutRow"><dt>Account</dt><dd>{{ $vendor->account_holder ?: '—' }}@if ($vendor->account_number)<br>{{ $vendor->account_number }}@endif @if ($vendor->ifsc)<br><span class="muted">{{ $vendor->ifsc }}</span>@endif</dd></div>
                <div class="aboutRow"><dt>Note</dt><dd>{!! \App\Support\Linkify::html($vendor->note) !!}</dd></div>
            </dl>
        </section>
    </div>

    <div>
        <section class="card">
            <div class="cardHead">
                <h2>Work history</h2>
                <span class="cardNote">{{ $jobsDone + $jobsUpcoming }} {{ $jobsDone + $jobsUpcoming === 1 ? 'job' : 'jobs' }}</span>
            </div>
            <div style="padding: 12px 18px 0">
                <div class="filterPills" id="timelineTabs" role="group" aria-label="History filter">
                    <button type="button" class="is-active" data-filter="all">All</button>
                    <button type="button" data-filter="job">Jobs</button>
                    <button type="button" data-filter="payment">Payments</button>
                </div>
            </div>
            @if ($timeline === [])
                <p class="listEmpty">This vendor has not been used in planning yet.</p>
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
                                <div class="tlMeta">{{ $entry['meta'] ? $entry['meta'].' · ' : '' }}{{ $entry['when'] }}</div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <div>
        <section class="card">
            <div class="cardHead"><h2>Work with us</h2></div>
            <div class="miniStats">
                <div class="miniStat"><div class="k">Jobs done</div><div class="v">{{ $jobsDone }}</div></div>
                <div class="miniStat"><div class="k">Upcoming</div><div class="v">{{ $jobsUpcoming }}</div></div>
                @if ($canRates)
                    <div class="miniStat"><div class="k">Total billed</div><div class="v">{{ $money($billed) }}</div></div>
                    <div class="miniStat"><div class="k">Advances paid</div><div class="v">{{ $money($paid) }}</div></div>
                    <div class="miniStat wide"><div class="k">Balance due</div><div class="v {{ $balance < -0.004 ? 'is-overpaid' : '' }}">{{ $balance < -0.004 ? $money(abs($balance)).' overpaid' : $money($balance) }}</div></div>
                @endif
                <div class="miniStat wide"><div class="k">Last used</div><div class="v">{{ $lastUsed ?? '—' }}</div></div>
            </div>
            @if ($canRates && $billed > 0)
                <div class="paidBar">
                    <div class="barTrack"><span class="barFill is-success" style="width: {{ $paidPercent }}%"></span></div>
                    <div class="paidMeta"><span>Paid {{ $paidPercent }}%</span><span>of {{ $money($billed) }}</span></div>
                </div>
            @endif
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
