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
    $balanceLabel = function ($amount) use ($money) {
        $amount = round((float) $amount, 2);

        if ($amount < -0.004) {
            return $money(abs($amount)).' overpaid';
        }

        return $money($amount);
    };
    $modes = ['cash' => 'Cash', 'bank' => 'Bank', 'upi' => 'UPI'];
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
        <button type="button" data-planning-tab="advances" aria-selected="false">Advances</button>
        <button type="button" data-planning-tab="summary" aria-selected="false">Summary</button>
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
    </div>

    <div data-planning-panel="manpower" hidden>
        <p class="lead">People going on this job. Wage is days × daily rate. Leave days and rate blank when only the roster is known. Wage is a job cost. An advance to a person is recorded on Advances and does not increase the wage.</p>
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

    <div data-planning-panel="advances" hidden>
        <p class="lead">Record the advance being paid. It reduces the balance still payable. It does not change the job cost or the margin. Add another row when a vendor asks for a further advance.</p>
        <div class="formActions">
            <button type="button" class="btn secondary" id="addAdvance">Add advance</button>
        </div>
        <div class="tableWrap">
            <table class="data">
                <thead>
                    <tr>
                        <th>Paid to</th>
                        <th>Name</th>
                        <th class="num">Amount</th>
                        <th>Date</th>
                        <th>Mode</th>
                        <th>Reference</th>
                        <th>Remarks</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="advanceBody">
                    @foreach ($advanceRows as $index => $row)
                        @php $party = ($row['party_type'] ?? 'vendor') === 'user' ? 'user' : 'vendor'; @endphp
                        <tr class="advanceRow">
                            <td>
                                <select class="advanceParty" name="advances[{{ $index }}][party_type]">
                                    <option value="vendor" @selected($party === 'vendor')>Vendor</option>
                                    <option value="user" @selected($party === 'user')>Manpower</option>
                                </select>
                            </td>
                            <td>
                                <div class="advanceVendorWrap" @if ($party !== 'vendor') hidden @endif>
                                    <select class="advanceVendor" name="advances[{{ $index }}][vendor_id]" @disabled($party !== 'vendor')>
                                        <option value="">Select vendor</option>
                                        @foreach ($vendors as $vendor)
                                            <option value="{{ $vendor->id }}" @selected((string) ($row['vendor_id'] ?? '') === (string) $vendor->id)>{{ $vendor->name }}</option>
                                        @endforeach
                                    </select>
                                    <div class="advanceRemain muted" hidden></div>
                                </div>
                                <div class="advanceUserWrap" @if ($party !== 'user') hidden @endif>
                                    <select class="advanceUser" name="advances[{{ $index }}][user_id]" @disabled($party !== 'user')>
                                        <option value="">Select person</option>
                                        @foreach ($people as $person)
                                            <option value="{{ $person->id }}" @selected((string) ($row['user_id'] ?? '') === (string) $person->id)>{{ $person->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </td>
                            <td><input class="planningRate advanceAmount" type="number" name="advances[{{ $index }}][amount]" value="{{ $row['amount'] ?? '' }}" min="0" step="0.01" inputmode="decimal"></td>
                            <td><input type="date" name="advances[{{ $index }}][paid_on]" value="{{ $row['paid_on'] ?? '' }}"></td>
                            <td>
                                <select name="advances[{{ $index }}][mode]">
                                    @foreach ($modes as $value => $label)
                                        <option value="{{ $value }}" @selected(($row['mode'] ?? 'cash') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td><input type="text" name="advances[{{ $index }}][reference]" value="{{ $row['reference'] ?? '' }}" maxlength="120"></td>
                            <td><input type="text" name="advances[{{ $index }}][remarks]" value="{{ $row['remarks'] ?? '' }}" maxlength="500"></td>
                            <td><button type="button" class="textBtn" data-remove-row>Remove</button></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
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
                            <th>Balance due</th>
                            <th class="num">Cost</th>
                            <th class="num">GST</th>
                            <th class="num">Gross</th>
                            <th class="num">Advances</th>
                            <th class="num">Balance</th>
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
                                <td class="num">{{ $money($vendor['advances']) }}</td>
                                <td class="num {{ $vendor['balance'] < -0.004 ? 'is-overpaid' : '' }}">{{ $balanceLabel($vendor['balance']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="3">Total</th>
                            <th class="num">{{ $money($summary['vendor_taxable']) }}</th>
                            <th class="num">{{ $money($summary['vendor_gst']) }}</th>
                            <th class="num">{{ $money($summary['vendor_taxable'] + $summary['vendor_gst']) }}</th>
                            <th class="num">{{ $money($summary['vendor_advances']) }}</th>
                            <th class="num {{ $summary['vendor_balance'] < -0.004 ? 'is-overpaid' : '' }}">{{ $balanceLabel($summary['vendor_balance']) }}</th>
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
                            <th class="num">Advances</th>
                            <th class="num">Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($summary['people'] as $person)
                            <tr>
                                <td>{{ $person['name'] }}</td>
                                <td>{{ $person['role'] }}</td>
                                <td class="num">{{ $money($person['wage']) }}</td>
                                <td class="num">{{ $money($person['advances']) }}</td>
                                <td class="num {{ $person['balance'] < -0.004 ? 'is-overpaid' : '' }}">{{ $balanceLabel($person['balance']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="2">Total</th>
                            <th class="num">{{ $money($summary['wages']) }}</th>
                            <th class="num">{{ $money($summary['people_advances']) }}</th>
                            <th class="num {{ $summary['people_balance'] < -0.004 ? 'is-overpaid' : '' }}">{{ $balanceLabel($summary['people_balance']) }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif

        @if ($summary['removed_assigned'] > 0)
            <p class="muted">Lines removed from the quotation stay on Items with their vendor and cost, and are left out of this summary.</p>
        @endif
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

    <template id="advanceTemplate">
        <tr class="advanceRow">
            <td>
                <select class="advanceParty" data-name="party_type">
                    <option value="vendor">Vendor</option>
                    <option value="user">Manpower</option>
                </select>
            </td>
            <td>
                <div class="advanceVendorWrap">
                    <select class="advanceVendor" data-name="vendor_id">
                        <option value="">Select vendor</option>
                        @foreach ($vendors as $vendor)
                            <option value="{{ $vendor->id }}">{{ $vendor->name }}</option>
                        @endforeach
                    </select>
                    <div class="advanceRemain muted" hidden></div>
                </div>
                <div class="advanceUserWrap" hidden>
                    <select class="advanceUser" data-name="user_id" disabled>
                        <option value="">Select person</option>
                    </select>
                </div>
            </td>
            <td><input class="planningRate advanceAmount" type="number" data-name="amount" min="0" step="0.01" inputmode="decimal"></td>
            <td><input type="date" data-name="paid_on"></td>
            <td>
                <select data-name="mode">
                    @foreach ($modes as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </td>
            <td><input type="text" data-name="reference" maxlength="120"></td>
            <td><input type="text" data-name="remarks" maxlength="500"></td>
            <td><button type="button" class="textBtn" data-remove-row>Remove</button></td>
        </tr>
    </template>
</form>
@endsection

@push('scripts')
<script src="{{ asset('js/planning.js') }}?v=2"></script>
@endpush
