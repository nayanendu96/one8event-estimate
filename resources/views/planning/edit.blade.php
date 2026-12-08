@extends('layouts.admin')

@section('title', 'Planning')

@section('content')
@php
    $plainNumber = function ($value) {
        if ($value === null || $value === '') {
            return '';
        }

        $number = (float) $value;

        if (abs($number - round($number)) < 0.00001) {
            return (string) (int) round($number);
        }

        return rtrim(rtrim(number_format($number, 2, '.', ''), '0'), '.');
    };
    $money = fn ($amount) => number_format((float) $amount, 2, '.', ',');
@endphp
<form id="planningForm" method="post" action="{{ route('planning.update', $planning) }}" autocomplete="off">
    @csrf
    @method('PUT')
    <input type="hidden" name="return_tab" value="{{ $tab }}">

    <div class="pageHead">
        <div>
            <h1>{{ $company }}</h1>
            <p class="muted">Event date: {!! $event !== '' ? $event : '—' !!} · <a href="{{ $quotationUrl }}">Open quotation</a></p>
        </div>
        <button class="btn" type="submit">Save</button>
    </div>

    @if (session('status'))
        <p class="notice">{{ session('status') }}</p>
    @endif

    @if ($errors->any())
        <div class="formError">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    @unless ($accepted)
        <p class="warning">This quotation is no longer accepted. The plan is kept.</p>
    @endunless

    <nav class="tabs" role="tablist" aria-label="Planning">
        <button type="button" data-planning-tab="items" aria-selected="false">Items</button>
        <button type="button" data-planning-tab="manpower" aria-selected="false">Manpower</button>
        <button type="button" data-planning-tab="summary" aria-selected="false">Summary</button>
        <button type="button" data-planning-tab="changes" aria-selected="false">Changes</button>
    </nav>

    <div data-planning-panel="items">
        <p class="lead">Choose the vendor and the agreed rate for each line. The rate is exclusive of GST. Amount is size × qty × rate, the same way as the quotation.</p>
        <label class="field">
            <span>Notes</span>
            <textarea name="notes" maxlength="2000">{{ old('notes', $planning->notes) }}</textarea>
        </label>

        @if ($groups === [])
            <p class="empty">This quotation has no lines to plan.</p>
        @endif

        @foreach ($groups as $group)
            @php $activeLines = collect($group['lines'])->where('removed', false); @endphp
            <div class="categoryBlock" data-category>
                <div class="categoryBar">
                    <h2>{{ $group['name'] }}</h2>
                    @if ($activeLines->isNotEmpty())
                        <label>
                            Assign vendor to this category
                            <select class="categoryVendor">
                                <option value="">Select vendor</option>
                                @foreach ($vendors as $vendor)
                                    <option value="{{ $vendor->id }}" data-gst="{{ $vendor->gstin ? '18' : '0' }}">{{ $vendor->name }}</option>
                                @endforeach
                            </select>
                        </label>
                    @endif
                </div>
                <div class="tableWrap">
                    <table class="data">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Size</th>
                                <th>Unit</th>
                                <th class="num">Qty</th>
                                <th class="num">B2V</th>
                                <th>Vendor</th>
                                <th class="num">Agreed rate</th>
                                <th class="num">Amount</th>
                                <th class="num">GST %</th>
                                <th class="num">GST</th>
                                <th class="num">Gross</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($group['lines'] as $line)
                                @php
                                    $selectedVendor = (string) old('lines.'.$line->id.'.vendor_id', $line->vendor_id);
                                    $agreed = old('lines.'.$line->id.'.agreed_rate', $plainNumber($line->agreed_rate));
                                    $gst = old('lines.'.$line->id.'.gst_rate', $plainNumber($line->gst_rate));
                                @endphp
                                <tr class="planningLine {{ $line->removed ? 'lineRemoved' : '' }}" data-unit="{{ $line->unit }}" data-qty="{{ $line->qty }}">
                                    <td>
                                        {{ $line->item_name !== '' ? $line->item_name : '—' }}
                                        @if ($line->description)
                                            <div class="muted">{{ $line->description }}</div>
                                        @endif
                                        @if ($line->removed)
                                            <span class="badge">Removed</span>
                                        @endif
                                    </td>
                                    <td>{{ $line->size !== '' ? $line->size : '—' }}</td>
                                    <td>{{ $line->unit !== '' ? $line->unit : '—' }}</td>
                                    <td class="num">{{ $line->qty !== '' ? $line->qty : '—' }}</td>
                                    <td class="num">{{ $line->b2v_rate === null ? '—' : $money($line->b2v_rate) }}</td>
                                    @if ($line->removed)
                                        <td>{{ $line->vendor?->name ?? '—' }}</td>
                                        <td class="num">{{ $line->agreed_rate === null ? '—' : $money($line->agreed_rate) }}</td>
                                        <td class="num">{{ $money($line->amount) }}</td>
                                        <td class="num">{{ $plainNumber($line->gst_rate) }}</td>
                                        <td class="num">{{ $money($line->gst_amount) }}</td>
                                        <td class="num">{{ $money($line->gross()) }}</td>
                                    @else
                                        <td>
                                            <select class="lineVendor" name="lines[{{ $line->id }}][vendor_id]">
                                                <option value="" @selected($selectedVendor === '')>Select vendor</option>
                                                @foreach ($vendors as $vendor)
                                                    <option value="{{ $vendor->id }}" data-gst="{{ $vendor->gstin ? '18' : '0' }}" @selected($selectedVendor === (string) $vendor->id)>{{ $vendor->name }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td>
                                            <input class="lineRate planningRate" type="number" name="lines[{{ $line->id }}][agreed_rate]" value="{{ $agreed }}" min="0" step="0.01" inputmode="decimal">
                                        </td>
                                        <td class="num lineAmount">{{ $money($line->amount) }}</td>
                                        <td>
                                            <input class="lineGst planningGst" type="number" name="lines[{{ $line->id }}][gst_rate]" value="{{ $gst }}" min="0" max="100" step="0.01" inputmode="decimal">
                                        </td>
                                        <td class="num lineGstAmount">{{ $money($line->gst_amount) }}</td>
                                        <td class="num lineGross">{{ $money($line->gross()) }}</td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach

        @if ($groups !== [])
            <h2 class="sectionTitle">Vendor spend</h2>
            <div class="summaryTotals" id="itemTotals">
                <div>
                    <span class="muted">Amount</span>
                    <strong data-total="amount">0.00</strong>
                </div>
                <div>
                    <span class="muted">GST</span>
                    <strong data-total="gst">0.00</strong>
                </div>
                <div>
                    <span class="muted">Total</span>
                    <strong data-total="gross">0.00</strong>
                </div>
            </div>
            <div class="tableWrap">
                <table class="data">
                    <thead>
                        <tr>
                            <th>Vendor</th>
                            <th class="num">Amount</th>
                            <th class="num">GST</th>
                            <th class="num">Total</th>
                        </tr>
                    </thead>
                    <tbody id="vendorSpendBody"></tbody>
                </table>
            </div>
        @endif
    </div>

    <div data-planning-panel="manpower" hidden>
        <p class="lead">People going on this job. Wage is days × daily rate. Leave days and rate blank when only the roster is known.</p>
        <div class="tableWrap">
            <table class="data">
                <thead>
                    <tr>
                        <th>Person</th>
                        <th>Role</th>
                        <th class="num">Days</th>
                        <th class="num">Daily rate</th>
                        <th class="num">Wage</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="manpowerBody">
                    @foreach ($manpowerRows as $index => $row)
                        <tr class="manpowerRow">
                            <td>
                                <select class="manpowerUser" name="manpower[{{ $index }}][user_id]">
                                    <option value="">Select person</option>
                                    @foreach ($people as $person)
                                        <option value="{{ $person->id }}" data-labour="{{ $person->labourProfile ? '1' : '0' }}" data-driver="{{ $person->driverProfile ? '1' : '0' }}" @selected((string) ($row['user_id'] ?? '') === (string) $person->id)>{{ $person->name }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                <select class="manpowerRole" name="manpower[{{ $index }}][role]">
                                    <option value="labour" @selected(($row['role'] ?? '') === 'labour')>Labour</option>
                                    <option value="driver" @selected(($row['role'] ?? '') === 'driver')>Driver</option>
                                </select>
                            </td>
                            <td><input class="manpowerDays planningRate" type="number" name="manpower[{{ $index }}][days]" value="{{ $row['days'] ?? '' }}" min="0" step="0.01" inputmode="decimal"></td>
                            <td><input class="manpowerRate planningRate" type="number" name="manpower[{{ $index }}][rate]" value="{{ $row['rate'] ?? '' }}" min="0" step="0.01" inputmode="decimal"></td>
                            <td class="num manpowerAmount">{{ $money(\App\Services\PlanningSheet::wage($row['days'] ?? '', $row['rate'] ?? '')) }}</td>
                            <td><button type="button" class="textBtn" data-remove-row>Remove</button></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="formActions">
            <button type="button" class="btn secondary" id="addManpower">Add person</button>
        </div>
    </div>

    <div data-planning-panel="summary" hidden>
        <p class="lead">Figures are from the last save. Vendor GST is tracked for the amount payable. It is not part of the job cost.</p>
        @if ($summary['show_client'])
            <div class="summaryTotals">
                <div>
                    <span class="muted">Client amount before GST</span>
                    <strong>{{ $money($summary['client_taxable']) }}</strong>
                </div>
                <div>
                    <span class="muted">Client GST</span>
                    <strong>{{ $money($summary['client_gst']) }}</strong>
                </div>
                <div>
                    <span class="muted">Client grand total</span>
                    <strong>{{ $money($summary['client_grand']) }}</strong>
                </div>
                <div>
                    <span class="muted">Job cost</span>
                    <strong>{{ $money($summary['job_cost']) }}</strong>
                </div>
                <div>
                    <span class="muted">Planned margin</span>
                    <strong class="{{ $summary['margin'] < -0.004 ? 'is-overpaid' : '' }}">
                        {{ $money($summary['margin']) }}
                        @if ($summary['margin_percent'] !== null)
                            <span class="muted">({{ number_format($summary['margin_percent'], 1) }}%)</span>
                        @endif
                    </strong>
                </div>
            </div>
        @else
            <div class="summaryTotals">
                <div>
                    <span class="muted">Job cost</span>
                    <strong>{{ $money($summary['job_cost']) }}</strong>
                </div>
            </div>
        @endif

        <h2 class="sectionTitle">Vendors</h2>
        @if ($summary['vendors'] === [])
            <p class="empty">No vendor cost yet.</p>
        @else
            <div class="tableWrap">
                <table class="data">
                    <thead>
                        <tr>
                            <th>Vendor</th>
                            <th>Credit</th>
                            <th>Due date</th>
                            <th class="num">Cost</th>
                            <th class="num">GST</th>
                            <th class="num">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($summary['vendors'] as $vendor)
                            <tr>
                                <td>{{ $vendor['name'] }}</td>
                                <td>{{ $vendor['credit_days'] === null ? '—' : $vendor['credit_days'].' days' }}</td>
                                <td>{{ $vendor['due'] !== '' ? $vendor['due'] : '—' }}</td>
                                <td class="num">{{ $money($vendor['taxable']) }}</td>
                                <td class="num">{{ $money($vendor['gst']) }}</td>
                                <td class="num">{{ $money($vendor['gross']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="3">Total</th>
                            <th class="num">{{ $money($summary['vendor_taxable']) }}</th>
                            <th class="num">{{ $money($summary['vendor_gst']) }}</th>
                            <th class="num">{{ $money($summary['vendor_taxable'] + $summary['vendor_gst']) }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif

        <h2 class="sectionTitle">Manpower</h2>
        @if ($summary['people'] === [])
            <p class="empty">No manpower yet.</p>
        @else
            <div class="tableWrap">
                <table class="data">
                    <thead>
                        <tr>
                            <th>Person</th>
                            <th>Role</th>
                            <th class="num">Wage</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($summary['people'] as $person)
                            <tr>
                                <td>{{ $person['name'] }}</td>
                                <td>{{ $person['role'] }}</td>
                                <td class="num">{{ $money($person['wage']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="2">Total</th>
                            <th class="num">{{ $money($summary['wages']) }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif

        @if ($summary['removed_assigned'] > 0)
            <p class="muted">Lines removed from the quotation stay on Items with their vendor and cost, and are left out of this summary.</p>
        @endif
    </div>

    <div data-planning-panel="changes" hidden>
        <p class="lead">Everyone who can open this plan sees who changed a value, and what it changed from and to. Recording starts when this plan is saved.</p>
        @php $changeGroups = $planning->changeGroups(); @endphp
        @forelse ($changeGroups as $entries)
            @php $change = $entries->first(); @endphp
            <h2 class="sectionTitle">{{ $change->user_name ?: ($change->user->name ?? 'Someone') }} · {{ $change->created_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</h2>
            <div class="tableWrap">
                <table class="data">
                    <thead>
                        <tr>
                            <th>What</th>
                            <th>From</th>
                            <th>To</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($entries->reverse() as $entry)
                            <tr>
                                <td>{{ $entry->subject }} · {{ $entry->field }}</td>
                                <td style="white-space: pre-wrap">{{ $entry->from_value ?? '—' }}</td>
                                <td style="white-space: pre-wrap">{{ $entry->to_value ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @empty
            <p class="empty">No changes yet. The first save starts this log.</p>
        @endforelse
    </div>

    <div class="formActions">
        <button class="btn" type="submit">Save</button>
        <a class="textBtn" href="{{ route('planning.index') }}">Back to planning</a>
    </div>

    <template id="manpowerTemplate">
        <tr class="manpowerRow">
            <td>
                <select class="manpowerUser" data-name="user_id">
                    <option value="">Select person</option>
                    @foreach ($people as $person)
                        <option value="{{ $person->id }}" data-labour="{{ $person->labourProfile ? '1' : '0' }}" data-driver="{{ $person->driverProfile ? '1' : '0' }}">{{ $person->name }}</option>
                    @endforeach
                </select>
            </td>
            <td>
                <select class="manpowerRole" data-name="role">
                    <option value="labour">Labour</option>
                    <option value="driver">Driver</option>
                </select>
            </td>
            <td><input class="manpowerDays planningRate" type="number" data-name="days" min="0" step="0.01" inputmode="decimal"></td>
            <td><input class="manpowerRate planningRate" type="number" data-name="rate" min="0" step="0.01" inputmode="decimal"></td>
            <td class="num manpowerAmount">0.00</td>
            <td><button type="button" class="textBtn" data-remove-row>Remove</button></td>
        </tr>
    </template>
</form>
@endsection

@push('scripts')
<script src="{{ asset('js/planning.js') }}?v=3"></script>
@endpush
