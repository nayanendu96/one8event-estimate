<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Vendor Requirement - ONE8 EVENT</title>
<meta name="HandheldFriendly" content="true">
<meta name="viewport" content="width=device-width, initial-scale=0.666667, maximum-scale=0.666667, user-scalable=0">
<meta name="viewport" content="width=device-width">
<link href="{{ $appBase }}/css/style.css?v=14" rel="stylesheet" type="text/css" />
<script>
    var estimateCategories = @json($categories);
    var estimateId = '';
    var estimateData = @json($estimateData);
    var estimateLocked = false;
    var estimateIsManager = false;
    var estimateIsAdmin = false;
    var estimateAppBase = @json($appBase);
    var estimateSpectator = false;
    var estimateUpdatedAt = '';
    var estimateEditToken = '';
    var estimateAppConfig = {
        mode: 'vendor',
        rateMode: 'b2v',
        enableSave: false,
        enablePrint: false,
        enableRateToggle: false,
        enableVendorCheckbox: false,
        searchItemsMode: 'b2v',
        documentTitle: 'Vendor Requirement by ONE8 EVENT X',
        pageFile: 'vendor-requirement',
        searchItemsApi: 'api/items/search',
        exportVendorApi: 'vendor-requirement/export',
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
<script src="{{ $appBase }}/js/estimate.js?v=18" defer></script>
</head>
<body class="vendor-requirement-page">
<header>
    <div class="page">
        <div class="hdRow">
            <div class="hdClm01">
                <div class="rateToggle no-print vendorRateBadge" role="status" aria-label="Rate type">
                    <span class="rateToggleBtn is-active">B2V Rate</span>
                </div>
                <div class="estimateNav no-print">
                    <button type="button" class="estimateActionBtn estimateExportVendorBtn">Export Excel</button>
                    <button type="button" class="estimateActionBtn" onclick="window.close();">Close</button>
                </div>
            </div>
            <div class="hdClm02">
                <span class="tclr01">ONE</span><span class="tclr02">8</span> EVENT
            </div>
            <div class="hdClm03">
                <img height="20" src="{{ $appBase }}/image/front_print_size-01.png" alt="">
            </div>
        </div>

        <div class="hData">
            <table>
                <tr>
                    <th style="border-right: none;">PROJECT TYPE</th>
                    <td style="border-left: none; border-right: none;"><input type="text" placeholder="" class="txtfld projectTypeInput"></td>
                    <th style="border-right: none; border-left: none;">COMPANY NAME</th>
                    <td style="border-left: none;"><input type="text" placeholder="" class="txtfld companyNameInput"></td>
                </tr>
                <tr>
                    <th style="border-right: none;">PROJECT OWNER</th>
                    <td style="border-left: none; border-right: none;"><input type="text" placeholder="" class="txtfld projectOwnerInput"></td>
                    <th style="border-right: none; border-left: none;">EVENT DATE</th>
                    <td style="border-left: none;"><input type="text" placeholder="" class="txtfld eventDateInput"></td>
                </tr>
            </table>
        </div>
    </div>
</header>
<section class="formArea">
<div class="page">
    <p class="vendorRequirementNote no-print">Edit freely — nothing is saved. Export to Excel when ready; further changes happen in Excel.</p>
    <div class="frmTable">
        <table>
            <thead>
                <tr>
                    <th style="width: 33%;">ITEM NAME</th>
                    <th style="width: 20%;">DESCRIPTION</th>
                    <th style="width: 9%;">SIZE</th>
                    <th style="width: 5%;">SQFT</th>
                    <th class="qtyHeadCell" style="width: 4%;">QTY<span class="addDayBtn no-print" title="Add a Day column">+ Day</span></th>
                    <th style="width: 6%;">RATE</th>
                    <th style="width: 8%;">AMT</th>
                    <th style="width: 10%;">SUB TOTAL</th>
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

            <tbody class="tbdy-footer">
                <tr>
                    <th colspan="4">VENDOR REQUIREMENT AMOUNT IN WORDS</th>
                    <th colspan="5">AMOUNTS</th>
                </tr>
                <tr>
                    <th colspan="4" rowspan="3" class="amount-in-words">Zero Rupees And Zero Paisa Only.</th>
                    <th colspan="3" class="amount-label">TOTAL</th>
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
</body>
</html>
