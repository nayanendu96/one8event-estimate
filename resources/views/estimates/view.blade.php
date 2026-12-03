<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Quotation by WOAN EIGHT EVENT</title>
<meta name="HandheldFriendly" content="true">
<meta name="viewport" content="width=device-width, initial-scale=0.666667, maximum-scale=0.666667, user-scalable=0">
<meta name="viewport" content="width=device-width">
<link href="{{ $appBase }}/css/style.css?v=11" rel="stylesheet" type="text/css" />
<link href="{{ $appBase }}/css/print.css" rel="stylesheet" media="print" />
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
<style>
  .quotationViewBar {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    padding: 10px 16px;
    background: #fff;
    border-bottom: 1px solid #e4e4e4;
    position: sticky;
    top: 0;
    z-index: 30;
  }
  body.quotation-view .hdRow {
    align-items: center;
  }
  body.quotation-view .hdRow > div {
    width: auto;
  }
  body.quotation-view .hdClm01 {
    flex: 0 0 20%;
  }
  body.quotation-view .hdClm02 {
    flex: 1 1 60%;
  }
  body.quotation-view .hdClm03 {
    flex: 0 0 20%;
  }
  body.quotation-view .companyBrandTitle {
    font-size: 15px;
  }
  body.quotation-view .companyBrandAddress {
    font-size: 9px;
  }
  body.quotation-view .quotationNumber {
    margin-bottom: 0;
    font-size: 12px;
  }
  body.quotation-view header .no-print,
  body.quotation-view section .no-print,
  body.quotation-view footer .no-print {
    display: none !important;
  }
  body.quotation-view .txtfld,
  body.quotation-view select {
    pointer-events: none;
  }
  @media print {
    .quotationViewBar { display: none !important; }
  }
</style>
<script>
    var estimateCategories = @json($categories);
    var estimateId = @json($estimateId);
    var estimateData = @json($estimateData);
    var estimateLocked = {{ $estimateLocked ? 'true' : 'false' }};
    var estimateIsManager = {{ $hideRates ? 'true' : 'false' }};
    var estimateIsAdmin = false;
    var estimateAppBase = @json($appBase);
    var estimateSpectator = true;
    var estimateUpdatedAt = @json($estimateUpdatedAt);
    var estimateEditToken = '';
    var estimateAppConfig = {
        pageFile: 'estimate',
        saveApi: 'api/estimates/save',
        getApi: 'api/estimates/get',
        acquireEditApi: 'api/estimates/acquire-edit',
        releaseEditApi: 'api/estimates/release-edit',
        searchItemsApi: 'api/items/search',
        enableSave: false,
        documentTitle: 'Quotation by WOAN EIGHT EVENT',
        csrfToken: @json(csrf_token())
    };
</script>
<script src="{{ $appBase }}/js/estimate.js?v=14" defer></script>
</head>
<body class="{{ $bodyClass }}">
<div class="quotationViewBar no-print">
    <button type="button" class="estimateActionBtn estimatePrintBtn">Print</button>
    @if ($canEdit)
        <a class="estimateActionBtn" href="{{ url('/estimate?id='.$estimateId.'&start=1') }}">Edit</a>
    @endif
</div>
<header>
    <div class="page">
        <div class="hdRow">
            <div class="hdClm01">
                <div class="quotationNumber">{{ $quotationNumber }}</div>
            </div>
            <div class="hdClm02">
                {!! $brandHtml !!}
            </div>
            <div class="hdClm03">
                <img height="20" src="{{ $appBase }}/image/front_print_size-01.png" alt="">
            </div>
        </div>
        <div class="hData">
            <table>
                <tr>
                    <th style="border-right: none;">ORGANISATION NAME</th>
                    <td style="border-left: none; border-right: none;"><input type="text" class="txtfld companyNameInput" readonly></td>
                    <th style="border-right: none; border-left: none;">QUOTATION DATE</th>
                    <td style="border-left: none;"><input type="text" class="txtfld quotationDateInput" value="{{ $defaultQuotationDate }}" readonly></td>
                </tr>
                <tr>
                    <th style="border-right: none;">ORGANISATION ADDRESS</th>
                    <td style="border-left: none; border-right: none;"><input type="text" class="txtfld organisationAddressInput" readonly></td>
                    <th style="border-right: none; border-left: none;">EVENT DATE</th>
                    <td style="border-left: none;"><input type="text" class="txtfld eventDateInput" readonly></td>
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
                    <th colspan="9"></th>
                </tr>
            </tbody>
            <tbody class="manager-hidden tbdy-footer">
                <tr>
                    <th colspan="4">QUOTATION AMOUNT IN WORDS</th>
                    <th colspan="5">AMOUNTS</th>
                </tr>
                <tr>
                    <th colspan="4" rowspan="3" class="amount-in-words">Zero Rupees And Zero Paisa Only.</th>
                    <th colspan="3" class="amount-label">TOTAL</th>
                    <th colspan="2" class="amount-value estimate-total">0</th>
                </tr>
                <tr class="discount-row is-hidden">
                    <th colspan="3" class="amount-label">DISCOUNT</th>
                    <th colspan="2" class="amount-value"><input type="text" class="txtfld discountInput" value="0" readonly></th>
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
                            <img height="60" src="{{ $appBase }}/image/stamp.jpg" alt=""><br>
                            <p>AUTHORIZED SIGNATORY</p>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td colspan="2" class="termsCell">
                        <div class="termsBox">
                            <h4>TERMS &amp; CONDITIONS</h4>
                            <ol class="termsList">
                                <li>Quotation Validity: The quotation provided is valid for 15 days from the date of issue.</li>
                                <li>Payment Terms: A 70% advance payment is required upon confirmation of the booking. The remaining 30% is due on the event day.</li>
                                <li>Additional Requirements: Any additional requirements or services beyond the initial scope will incur extra charges, which will be included in the final billing.</li>
                                <li>Delays: Any delays in approvals or bookings, due to seasonal or other factors, may result in revised rates.</li>
                                <li>Deliverables: All materials, designs, and other deliverables will be provided after full payment. Post-payment, we will also offer support for all deliverables.</li>
                                <li>TDS: All payments are subject to a 2% TDS deduction. If a company wishes to deduct more than 2% TDS, prior written notice must be given to us.</li>
                                <li>GST: We do not withhold any GST payment. Once the total payment is made, no further GST payments are pending from us.</li>
                            </ol>
                        </div>
                    </td>
                </tr>
            </table>
        </div>
    </div>
</footer>
</body>
</html>
