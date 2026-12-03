<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<meta name="csrf-token" content="{{ csrf_token() }}">

<title>Quotation by WOAN EIGHT EVENT</title>
<meta name="HandheldFriendly" content="true">
<meta name="viewport" content="width=device-width, initial-scale=0.666667, maximum-scale=0.666667, user-scalable=0">
<meta name="viewport" content="width=device-width">

<link href="css/style.css?v=12" rel="stylesheet" type="text/css" />
<link href="css/print.css" rel="stylesheet" media="print" />
<style media="print">
  .frmTable table {
    border-collapse: separate !important;
    border-spacing: 0 !important;
  }
  .frmTable thead tr th {
    background-color: #ff5400 !important;
    background-image: linear-gradient(#ff5400, #ff5400) !important;
    -webkit-box-shadow: inset 0 0 0 9999px #ff5400 !important;
    box-shadow: inset 0 0 0 9999px #ff5400 !important;
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
  }
</style>
<script>
    var estimateCategories = @json($categories);
    var estimateParties = @json($parties ?? []);
    var estimateId = @json($estimateId);
    var estimateData = @json($estimateData);
    var estimateLocked = {{ $estimateLocked ? 'true' : 'false' }};
    var estimateIsManager = {{ $hideRates ? 'true' : 'false' }};
    var estimateIsAdmin = {{ $isAdmin ? 'true' : 'false' }};
    var estimateAppBase = @json($appBase);
    var estimateSpectator = {{ ($isSpectator || $estimateLocked) ? 'true' : 'false' }};
    var estimateUpdatedAt = @json($estimateUpdatedAt);
    var estimateEditToken = @json($editTokenFromUrl);
    var estimateAppConfig = {
        pageFile: 'estimate',
        saveApi: 'api/estimates/save',
        getApi: 'api/estimates/get',
        acquireEditApi: 'api/estimates/acquire-edit',
        releaseEditApi: 'api/estimates/release-edit',
        searchItemsApi: 'api/items/search',
        vendorPage: 'vendor-requirement',
        exportVendorApi: 'vendor-requirement/export',
        documentTitle: 'Quotation by WOAN EIGHT EVENT',
        csrfToken: @json(csrf_token())
    };
    (function () {
        var token = estimateAppConfig.csrfToken;
        var orig = window.fetch;
        window.fetch = function (input, init) {
            init = init || {};
            var headers = new Headers(init.headers || {});
            if (!headers.has('X-CSRF-TOKEN')) {
                headers.set('X-CSRF-TOKEN', token);
            }
            init.headers = headers;
            init.credentials = init.credentials || 'same-origin';
            return orig.call(window, input, init);
        };
    })();
</script>
<script src="js/estimate.js?v=14" defer></script>
<style>
    .appTopbar {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        z-index: 40;
        display: flex;
        align-items: center;
        gap: 20px;
        height: 56px;
        padding: 0 20px;
        border-bottom: 3px solid #ff5400;
        background: #fff;
        font: 14px/1.45 Arial, Helvetica, sans-serif;
        color: #2a211c;
    }
    .appTopbar .brand {
        font-weight: 700;
        text-decoration: none;
        color: #e04800;
    }
    .appTopbar .topnav {
        display: flex;
        align-items: center;
        gap: 10px;
        flex: 1;
    }
    .appTopbar .topnav a {
        text-decoration: none;
        font-weight: 650;
        color: #2a211c;
        padding-bottom: 2px;
    }
    .appTopbar .topnav a.is-current {
        border-bottom: 2px solid #ff5400;
        color: #e04800;
    }
    .appTopbar .sectionDot { color: #f0b79a; }
    .appTopbar .topuser {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .appTopbar .topuser button {
        border: 1px solid #e4d5cb;
        background: #fff;
        color: #2a211c;
        border-radius: 4px;
        padding: 6px 12px;
        cursor: pointer;
        font: inherit;
    }
    @media screen {
        body { padding-top: 56px; }
    }
</style>
</head>
<body @if($bodyClass !== '') class="{{ $bodyClass }}" @endif>
@php
    $account = auth()->user();
    $canUsers = $account->allows('users.manage');
    $canItems = $account->allows('items.manage');
    $canParties = $account->allows('parties.manage');
    $canVendors = $account->allows('vendors.manage');
    $canMaster = $canUsers || $canItems || $canParties || $canVendors;
    $canEstimateList = $account->allows('estimates.list');
    $canEstimateCreate = $account->allows('estimates.create');
    $canEstimate = $canEstimateList || $canEstimateCreate;
    $estimateUrl = $canEstimateList
        ? ($account->isManager() ? route('estimates.manager') : route('estimates.index'))
        : route('estimate.editor');
    $masterUrl = $canUsers ? route('users.index') : ($canItems ? route('items.index') : ($canParties ? route('parties.index') : route('vendors.index')));
@endphp
<div class="appTopbar no-print">
    <a class="brand" href="{{ route('home') }}">Woan Eight Event</a>
    <nav class="topnav" aria-label="Sections">
        @if ($canMaster)
            <a href="{{ $masterUrl }}">Master</a>
        @endif
        @if ($canMaster && $canEstimate)
            <span class="sectionDot" aria-hidden="true">·</span>
        @endif
        @if ($canEstimate)
            <a href="{{ $estimateUrl }}" class="is-current" aria-current="page">Transaction</a>
        @endif
    </nav>
    <div class="topuser">
        <span>{{ $account->name }}</span>
        <form method="post" action="{{ route('logout') }}">
            @csrf
            <button type="submit">Log out</button>
        </form>
    </div>
</div>
@if ($isSpectator && !$estimateLocked && $estimateId !== '')
<div class="estimateSpectatorBanner no-print">
    <span class="estimateSpectatorText">View only — changes here will not be saved. Live updates from the editor appear automatically.</span>
    <button type="button" class="estimateActionBtn estimateStartEditBtn">Edit quotation</button>
    <span class="estimateLiveStatus is-hidden no-print" aria-live="polite"></span>
</div>
@elseif ($isSpectator && $estimateLocked && $estimateId !== '')
<div class="estimateSpectatorBanner no-print">
    <span class="estimateSpectatorText">View only — this quotation is locked.</span>
    <span class="estimateLiveStatus is-hidden no-print" aria-live="polite"></span>
</div>
@endif
@if ($estimateLocked)
<div class="estimateLockedBanner no-print">
    This quotation is locked and cannot be edited.@if ($canLock && $canList) Unlock it from <a href="{{ $isManager ? url('/manager/estimates') : url('/estimates') }}">Quotations</a>.@endif
</div>
@endif
<header>
    <div class="page">

        <div class="hdRow">
            <div class="hdClm01">
                <div class="quotationNumber" @if ($quotationNumber === '') hidden @endif>{{ $quotationNumber }}</div>
                <div class="rateToggle no-print" role="group" aria-label="Rate type">
                    <button type="button" class="rateToggleBtn" data-rate-mode="b2b">B2B</button>
                    <button type="button" class="rateToggleBtn is-active" data-rate-mode="d2c">B2C</button>
                </div>
                <div class="estimateNav no-print">
                    <button type="button" class="estimateIconBtn is-print estimatePrintBtn" title="Print" aria-label="Print"></button>
                    @if ($canLock && $estimateId !== '' && !$estimateLocked)
                    <form class="estimateIconForm" method="post" action="{{ url('/estimates/'.$estimateId.'/lock') }}" onsubmit="return confirm('Lock this quotation? It cannot be edited after locking.');">
                        @csrf
                        <input type="hidden" name="locked" value="1">
                        <input type="hidden" name="redirect" value="editor">
                        <button type="submit" class="estimateIconBtn is-lock" title="Lock">Lock</button>
                    </form>
                    @endif
                    @if ($canVendor && $estimateId !== '')
                    <button type="button" class="estimateActionBtn estimateCreateVendorBtn no-print">Create Vendor Requirement</button>
                    @endif
                    @if ($isAdmin)
                    <button type="button" class="estimateActionBtn estimateCalculatorBtn no-print">Calculator</button>
                    @endif
                    @if ($canCreate)
                    <a class="estimateActionBtn" href="{{ url('/estimate') }}">New quotation</a>
                    @endif
                    @if ($canList)
                    <a class="estimateActionBtn" href="{{ $isManager ? url('/manager/estimates') : url('/estimates') }}">Quotations</a>
                    @endif
                </div>
                <div class="estimateSaveStatus is-hidden no-print" role="status" aria-live="polite" aria-hidden="true"></div>
            </div>
            <div class="hdClm02">
                {!! $brandHtml !!}
            </div>
            <div class="hdClm03">
                <img height="20" src="image/front_print_size-01.png">
            </div>
        </div>

        <div class="hData">
            <table>
                <tr>
                    <th style="border-right: none;">ORGANISATION NAME</th>
                    <td style="border-left: none; border-right: none;">
                        <div class="orgPicker">
                            <input type="text" placeholder="Search party" class="txtfld companyNameInput" autocomplete="off" role="combobox" aria-expanded="false" aria-controls="orgPickerList">
                            @if ($canEdit)
                            <button type="button" class="orgPickerAdd no-print" aria-label="Add organisation">+</button>
                            @endif
                            <div class="orgPickerList no-print" id="orgPickerList" hidden></div>
                        </div>
                    </td>
                    <th style="border-right: none; border-left: none;">QUOTATION DATE</th>
                    <td style="border-left: none;"><input type="text" placeholder="" class="txtfld quotationDateInput" value="{{ $defaultQuotationDate }}"></td>
                </tr>
                <tr>
                    <th style="border-right: none;">ORGANISATION ADDRESS</th>
                    <td style="border-left: none; border-right: none;"><input type="text" placeholder="" class="txtfld organisationAddressInput"></td>
                    <th style="border-right: none; border-left: none;">EVENT DATE</th>
                    <td style="border-left: none;"><input type="text" placeholder="" class="txtfld eventDateInput"></td>
                </tr>
            </table>
        </div>

    </div>
</header>
<section class="formArea">
<div class="page">

    <div class="frmTable">
        <table>
            <thead>
                <tr>
                    <th style="width: 33%;">ITEM NAME</th>
                    <th style="width: 20%;">DESCRIPTION</th>
                    <th style="width: 9%;">SIZE</th>
                    <th style="width: 5%;">SQFT</th>
                    <th class="qtyHeadCell" style="width: 4%;">QTY<span class="addDayBtn no-print" title="Add a Day column">+ Day</span></th>
                    <th class="manager-hidden" style="width: 6%;">RATE</th>
                    <th class="manager-hidden" style="width: 8%;">AMT</th>
                    <th class="manager-hidden" style="width: 10%;">SUB TOTAL</th>
                    <th class="no-print">&nbsp;</th>
                </tr>
            </thead>
            {!! $groupHtml !!}

            <tbody class="add-group-row no-print">
                <tr>
                    <th colspan="9">
                        <div class="adGroupBtnBx">
                            <span class="addGrpBtn"><span>Add Group</span></span>
                        </div>
                    </th>
                </tr>
            </tbody>

            <tbody class="manager-hidden tbdy-footer">
                <tr>
                    <th colspan="4">
                        QUOTATION AMOUNT IN WORDS
                    </th>
                    <th colspan="5">
                        AMOUNTS
                    </th>
                </tr>
                <tr>
                    <th colspan="4" rowspan="3" class="amount-in-words">
                        Zero Rupees And Zero Paisa Only.
                    </th>
                    <th colspan="3" class="amount-label">
                        TOTAL
                        <span class="addDiscountBtn no-print">Add Discount</span>
                    </th>
                    <th colspan="2" class="amount-value estimate-total">0</th>
                </tr>
                <tr class="discount-row is-hidden">
                    <th colspan="3" class="amount-label">DISCOUNT</th>
                    <th colspan="2" class="amount-value">
                        <input type="text" class="txtfld discountInput" value="0"/>
                    </th>
                </tr>
                <tr class="subtotal-row is-hidden">
                    <th colspan="3" class="amount-label">SUB TOTAL</th>
                    <th colspan="2" class="amount-value estimate-subtotal">0</th>
                </tr>
                <tr>
                    <th colspan="3" class="amount-label">GST 18%</th>
                    <th colspan="2" class="amount-value estimate-gst">0</th>
                </tr>
                <tr>
                    <th colspan="3" class="amount-label">GRAND TOTAL</th>
                    <th colspan="2" class="amount-value estimate-grand-total">0</th>
                </tr>
            </tbody>

        </table>
    </div>


</div>
</section>

<footer>
    <div class="page">
    <div class="ftrData">
    <table>
        <tr>
            <td>
                <div class="bankDtls">
                    <h4>BANK DETAILS</h4>
                    <table style="font-weight:bold">
                        <tr style="border: 1px solid #000;">
                            <td>BANK NAME</td>
                            <td>AXIS BANK</td>
                        </tr>
                        <tr>
                            <td>ACCOUNT NO</td>
                            <td>925020040474333</td>
                        </tr>
                        <tr>
                            <td>IFSC CODE</td>
                            <td>UTIB0000259</td>
                        </tr>
                        <tr>
                            <td>ACCOUNT HOLDER'S NAME</td>
                            <td>Woan Eight Event Private Limited</td>
                        </tr>
                    </table>
                </div>
            </td>
            <td>
                <div class="signBx">
                    <h4>FOR : Woan Eight Event Private Limited</h4>
                    <img height="60px" src="image/stamp.jpg"/><br/>
                    <p>AUTHORIZED SIGNATORY</p>
                </div>
            </td>
        </tr>
        <tr>
            <td colspan="2" class="termsCell">
                <div class="termsBox">
                    <h4>TERMS &amp; CONDITIONS</h4>
                    <ol class="termsList">
                        <li>Quotation Validity: The quotation provided is valid for 15 days from the date of issue. </li>
                        <li>Payment Terms: A 70% advance payment is required upon confirmation of the booking. The
                        remaining 30% is due on the event day. </li>
                        <li>Additional Requirements: Any additional requirements or services beyond the initial scope
                        will incur extra charges, which will be included in the final billing. </li>
                        <li>Delays: Any delays in approvals or bookings, due to seasonal or other factors, may result in
                        revised rates. </li>
                        <li>Deliverables: All materials, designs, and other deliverables will be provided after full
                        payment. Post-payment, we will also offer support for all deliverables. </li>
                        <li>TDS: All payments are subject to a 2% TDS deduction. If a company wishes to deduct more
                        than 2% TDS, prior written notice must be given to us. </li>
                        <li>GST: We do not withhold any GST payment. Once the total payment is made, no further
                        GST payments are pending from us.</li>
                    </ol>
                </div>
            </td>
        </tr>
    </table>
    </div>
    </div>
</footer>

@if ($isAdmin)
<div class="estimateCalculatorModal no-print is-hidden" id="estimateCalculatorModal" role="dialog" aria-modal="true" aria-labelledby="estimateCalculatorTitle" aria-hidden="true">
    <div class="estimateCalculatorBackdrop" data-calculator-close tabindex="-1"></div>
    <div class="estimateCalculatorPanel">
        <div class="estimateCalculatorHeader">
            <h2 class="estimateCalculatorTitle" id="estimateCalculatorTitle">Profit calculator</h2>
            <button type="button" class="estimateCalculatorClose" data-calculator-close aria-label="Close">&times;</button>
        </div>
        <p class="estimateCalculatorEmptyNote is-hidden">Add priced line items to see profit.</p>
        <div class="estimateCalculatorSummary">
            <div class="estimateCalculatorSummaryRow">
                <span class="estimateCalculatorLabel">Line total (revenue)</span>
                <span class="estimateCalculatorValue estimateCalculatorRevenue">0</span>
            </div>
            <div class="estimateCalculatorSummaryRow">
                <span class="estimateCalculatorLabel">B2V cost total</span>
                <span class="estimateCalculatorValue estimateCalculatorB2vCost">0</span>
            </div>
            <div class="estimateCalculatorSummaryRow estimateCalculatorSummaryRow--input">
                <label class="estimateCalculatorLabel" for="estimateCalculatorAdditional">Additional cost</label>
                <input type="text" id="estimateCalculatorAdditional" class="estimateCalculatorAdditionalInput estimateCalculatorField" value="0" inputmode="decimal" autocomplete="off">
            </div>
            <div class="estimateCalculatorSummaryRow estimateCalculatorSummaryRow--profit">
                <span class="estimateCalculatorLabel">Estimated profit</span>
                <span class="estimateCalculatorValue estimateCalculatorProfit">0</span>
            </div>
        </div>
        <div class="estimateCalculatorMissingWrap is-hidden">
            <p class="estimateCalculatorMissingTitle">These lines have no B2V rate in the chart — enter a temporary rate in the table below (session only), or add cost under Additional cost:</p>
            <ul class="estimateCalculatorMissingList"></ul>
        </div>
        <div class="estimateCalculatorDetailWrap">
            <table class="estimateCalculatorTable">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Unit</th>
                        <th>Qty</th>
                        <th>B2V / temp. rate</th>
                        <th>Line cost</th>
                        <th>Line revenue</th>
                    </tr>
                </thead>
                <tbody class="estimateCalculatorTableBody"></tbody>
            </table>
        </div>
        <div class="estimateCalculatorActions">
            <button type="button" class="estimateActionBtn estimateCalculatorRecalcBtn">Recalculate</button>
            <button type="button" class="estimateActionBtn" data-calculator-close>Close</button>
        </div>
    </div>
</div>
@endif

<div class="orgDialog no-print" id="orgDialog" hidden>
    <form class="orgDialogCard" id="orgDialogForm">
        <h2>Add organisation</h2>
        <label>
            <span>Name</span>
            <input type="text" name="business_name" required maxlength="255" autocomplete="off">
        </label>
        <label>
            <span>Short name</span>
            <input type="text" name="business_shortname" required maxlength="64" autocomplete="off">
        </label>
        <label>
            <span>Address</span>
            <textarea name="current_address" maxlength="1000" rows="3"></textarea>
        </label>
        <p class="orgDialogError" hidden></p>
        <div class="orgDialogActions">
            <button type="button" class="orgDialogCancel">Cancel</button>
            <button type="submit">Add</button>
        </div>
    </form>
</div>

@if ((string) request('start') === '1')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        setTimeout(function () {
            var button = document.querySelector('.estimateStartEditBtn');
            if (button && !button.disabled) {
                button.click();
            }
        }, 0);
    });
</script>
@endif
</body>
</html>
