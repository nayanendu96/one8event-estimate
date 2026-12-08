@extends('layouts.settings')

@section('title', 'Settings - Parties')

@section('settings')
@php
    $canAddParty = auth()->user()->allows('parties.add');
    $canOpenParty = auth()->user()->allowsAny(['parties.edit', 'parties.update']);
    $canDeleteParty = auth()->user()->allows('parties.delete');
@endphp
<section class="card">
    <div class="cardHead">
        <h2>Parties <span class="cardNote">Businesses used on quotations</span></h2>
        @if ($canAddParty)
            <a class="btn" href="{{ route('parties.create') }}" data-panel="{{ route('parties.create') }}"><i class="fa-solid fa-plus"></i> Add party</a>
        @endif
    </div>

    <div class="dirToolbar" data-directory data-noun-one="party" data-noun-many="parties">
        <div class="searchBox">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="search" data-dir-search placeholder="Search name, GSTIN, contact or phone" autocomplete="off">
        </div>
        <div class="filterPills" role="group" aria-label="Quick filter">
            <button type="button" class="is-active" data-dir-segment="all">All</button>
            <button type="button" data-dir-segment="withq">With quotations</button>
            <button type="button" data-dir-segment="noq">No quotations</button>
        </div>
        <select data-dir-select aria-label="State">
            <option value="">Any state</option>
            @foreach ($states as $state)
                <option value="{{ $state }}">{{ $state }}</option>
            @endforeach
        </select>
        <span class="dirCount" data-dir-count>{{ $parties->count() }} {{ $parties->count() === 1 ? 'party' : 'parties' }}</span>
    </div>

    <div class="tableWrap" data-dir-table>
        <table class="data">
            <thead>
                <tr>
                    <th>Party</th>
                    <th>State</th>
                    <th>Contacts</th>
                    <th class="num">Quotations</th>
                    <th>Last quotation</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($parties as $party)
                    @php
                        $stat = $stats->get(mb_strtolower(trim((string) $party->business_name)));
                        $quotationCount = $stat ? (int) $stat->quotations : 0;
                        $lastAt = $stat && $stat->last_at ? \Carbon\Carbon::parse($stat->last_at, 'Asia/Kolkata') : null;
                        $firstContact = $party->contacts->first();
                        $searchText = implode(' ', array_filter([
                            $party->business_name,
                            $party->business_shortname,
                            $party->gstin,
                            $party->state,
                            $party->contacts->pluck('name')->implode(' '),
                            $party->contacts->pluck('phone')->implode(' '),
                        ]));
                    @endphp
                    <tr class="dirRow" data-href="{{ route('parties.show', $party) }}" data-search="{{ $searchText }}" data-segments="{{ $quotationCount > 0 ? 'withq' : 'noq' }}" data-select="{{ $party->state }}">
                        <td>
                            <a class="entity" href="{{ route('parties.show', $party) }}">
                                @include('partials.avatar', ['name' => $party->business_name])
                                <div class="entityText">
                                    <div class="entityName">{{ $party->business_name }}</div>
                                    <div class="entitySub">{{ $party->business_shortname }}@if ($party->gstin) · {{ $party->gstin }}@endif</div>
                                </div>
                            </a>
                        </td>
                        <td>{{ $party->state ?: '—' }}</td>
                        <td>
                            @if ($firstContact)
                                {{ $firstContact->name }}
                                @if ($firstContact->phone)
                                    <span class="muted">{{ $firstContact->phone }}</span>
                                @endif
                                @if ($party->contacts->count() > 1)
                                    <span class="badge">+{{ $party->contacts->count() - 1 }} more</span>
                                @endif
                            @else
                                —
                            @endif
                        </td>
                        <td class="num">{{ $quotationCount ?: '—' }}</td>
                        <td class="muted">{{ $lastAt ? $lastAt->diffForHumans() : '—' }}</td>
                        <td class="actionsCell">
                            <div class="rowMenu">
                                <button type="button" class="iconBtn rowMenuBtn" aria-label="Actions" aria-haspopup="true" aria-expanded="false">
                                    <i class="fa-solid fa-ellipsis-vertical"></i>
                                </button>
                                <div class="rowMenuList" hidden>
                                    <a href="{{ route('parties.show', $party) }}"><i class="fa-solid fa-id-card"></i><span>View profile</span></a>
                                    @if ($canOpenParty)
                                        <a href="{{ route('parties.edit', $party) }}" data-panel="{{ route('parties.edit', $party) }}"><i class="fa-solid fa-pen"></i><span>Edit</span></a>
                                    @endif
                                    @if ($canDeleteParty)
                                    <form method="post" action="{{ route('parties.destroy', $party) }}">
                                        @csrf
                                        <button class="is-danger" type="submit" data-confirm="Delete {{ $party->business_name }}?"><i class="fa-solid fa-trash-can"></i><span>Delete</span></button>
                                    </form>
                                    @endif
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="empty">No parties yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="dirEmpty" data-dir-empty hidden>No parties match this search.</p>
</section>
<p class="infoStrip"><i class="fa-solid fa-circle-info"></i> Parties are matched to quotations by business name, so the quotation count follows the name typed on the quotation.</p>
@endsection

@push('scripts')
<script src="{{ asset('js/directory.js') }}?v=1"></script>
@endpush
