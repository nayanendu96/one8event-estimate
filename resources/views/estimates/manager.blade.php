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

@if (empty($estimates))
    <p class="empty">No quotations saved yet.</p>
@else
    @include('estimates.partials.party-filter')
    <div class="tableWrap">
        <table class="data">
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
                    @endphp
                    <tr class="quotationRow" data-view="{{ $viewUrl }}" data-company="{{ $company }}">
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
@endsection

@push('scripts')
<script>
    window.estimateListConfig = {
        parties: @json($parties ?? [])
    };
</script>
<script src="{{ asset('js/admin-estimates.js') }}?v=4"></script>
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
