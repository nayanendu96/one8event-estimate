(function () {
    'use strict';

    var categories = window.estimateCategories || [];
    var estimateId = window.estimateId || '';
    var estimateData = window.estimateData || {};
    var estimateAppBase = window.estimateAppBase || '';
    var appConfig = window.estimateAppConfig || {};
    var isVendorMode = appConfig.mode === 'vendor';
    var saveEnabled = appConfig.enableSave !== false;
    var isLocked = !!window.estimateLocked;
    var isManager = !!window.estimateIsManager;
    var isAdmin = !!window.estimateIsAdmin;
    var hideFinancials = isManager && !isVendorMode;
    var savedDiscount = '0';
    var GST_RATE = 0.18;
    var rateMode = appConfig.rateMode || 'd2c';
    var dayColumnVisible = false;
    var discountEditing = false;
    var isRestoring = false;
    var saveTimer = null;
    var saveStatusTimer = null;
    var saveRequestId = 0;
    var saveInFlight = false;
    var saveQueuedTable = null;
    var saveStatusEl = null;
    var hasUnsavedChanges = false;
    var isSpectator = !!window.estimateSpectator;
    var editToken = window.estimateEditToken || '';
    var expectedUpdatedAt = window.estimateUpdatedAt || '';
    var livePollTimer = null;
    var editHeartbeatTimer = null;
    var LIVE_POLL_MS = 5000;
    var EDIT_HEARTBEAT_MS = 60000;
    var DEFAULT_DOCUMENT_TITLE = appConfig.documentTitle || 'Quotation by WOAN EIGHT EVENT';

    var ones = [
        '', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten',
        'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'
    ];
    var tens = [
        '', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'
    ];

    function escapeHtml(text) {
        var div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function escapeAttr(text) {
        return String(text)
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }

    function parseAmount(value) {
        var num = parseFloat(String(value || '').replace(/,/g, '').trim());

        return isNaN(num) ? 0 : num;
    }

    function existingHeaderValue(key) {
        if (!estimateData || !estimateData.header || estimateData.header[key] == null) {
            return '';
        }

        return String(estimateData.header[key]);
    }

    function headerFieldValue(selector, key) {
        var input = document.querySelector(selector);

        if (input) {
            return input.value;
        }

        return existingHeaderValue(key);
    }

    function setHeaderFieldValue(selector, value) {
        var input = document.querySelector(selector);

        if (input) {
            input.value = value || '';
        }
    }

    function uppercaseInput(input) {
        if (!input || input.readOnly) {
            return;
        }

        var value = input.value;
        var upper = value.toUpperCase();

        if (value === upper) {
            return;
        }

        var start = input.selectionStart;
        var end = input.selectionEnd;

        input.value = upper;

        if (start !== null && end !== null) {
            input.setSelectionRange(start, end);
        }
    }

    function formatAmount(num) {
        return String(Math.round(num));
    }

    function twoDigits(num) {
        if (num < 20) {
            return ones[num];
        }

        return tens[Math.floor(num / 10)] + (num % 10 ? ' ' + ones[num % 10] : '');
    }

    function threeDigits(num) {
        var result = '';

        if (num >= 100) {
            result += ones[Math.floor(num / 100)] + ' Hundred';
            num %= 100;

            if (num) {
                result += ' ';
            }
        }

        if (num) {
            result += twoDigits(num);
        }

        return result;
    }

    function numberToWordsIndian(num) {
        num = Math.round(Math.abs(num));

        if (num === 0) {
            return 'Zero Rupees And Zero Paisa Only.';
        }

        var parts = [];
        var crore = Math.floor(num / 10000000);

        num %= 10000000;

        var lakh = Math.floor(num / 100000);

        num %= 100000;

        var thousand = Math.floor(num / 1000);

        num %= 1000;

        if (crore) {
            parts.push(threeDigits(crore) + ' Crore');
        }

        if (lakh) {
            parts.push(twoDigits(lakh) + ' Lakh');
        }

        if (thousand) {
            parts.push(twoDigits(thousand) + ' Thousand');
        }

        if (num) {
            parts.push(threeDigits(num));
        }

        return parts.join(' ') + ' Rupees And Zero Paisa Only.';
    }

    function buildCategorySelect() {
        var options = '<option value="">Select Category</option>';

        categories.forEach(function (category) {
            options += '<option value="' + category.id + '">' + escapeHtml(category.name) + '</option>';
        });

        return '<select class="categorySelect">' + options + '</select>';
    }

    /* Searchable category picker. The native <select> stays in the DOM (hidden) so all
       existing code that reads or sets select.value keeps working. */
    function categoryLabel(select) {
        var option = select.options[select.selectedIndex];

        return option && option.value !== '' ? option.text : '';
    }

    function syncCategoryCombo(select) {
        var combo = select && select._catCombo;

        if (!combo) {
            return;
        }

        combo.input.value = categoryLabel(select);
        combo.input.readOnly = !!select.disabled;
        combo.input.classList.toggle('is-disabled', !!select.disabled);
    }

    function enhanceCategorySelect(select) {
        if (!select || select._catCombo || !select.parentNode) {
            return;
        }

        var wrap = document.createElement('div');
        var input = document.createElement('input');
        var list = document.createElement('div');
        var activeIndex = -1;
        var shown = [];
        var valueDescriptor = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value');

        wrap.className = 'catCombo';
        input.type = 'text';
        input.className = 'catComboInput';
        input.placeholder = 'Select Category';
        input.autocomplete = 'off';
        input.setAttribute('role', 'combobox');
        input.setAttribute('aria-expanded', 'false');
        list.className = 'catComboList no-print';
        list.hidden = true;
        list.setAttribute('role', 'listbox');

        select.parentNode.insertBefore(wrap, select);
        wrap.appendChild(input);
        wrap.appendChild(list);
        wrap.appendChild(select);

        select._catCombo = { input: input };

        Object.defineProperty(select, 'value', {
            configurable: true,
            get: function () {
                return valueDescriptor.get.call(select);
            },
            set: function (next) {
                valueDescriptor.set.call(select, next);
                syncCategoryCombo(select);
            }
        });

        function closeList() {
            list.hidden = true;
            input.setAttribute('aria-expanded', 'false');
            activeIndex = -1;
        }

        function markActive() {
            Array.prototype.forEach.call(list.children, function (node, index) {
                node.classList.toggle('is-active', index === activeIndex);

                if (index === activeIndex && node.scrollIntoView) {
                    node.scrollIntoView({ block: 'nearest' });
                }
            });
        }

        function renderList(query) {
            var needle = String(query || '').trim().toLowerCase();

            shown = Array.prototype.filter.call(select.options, function (option) {
                if (option.value === '') {
                    return needle === '';
                }

                return needle === '' || option.text.toLowerCase().indexOf(needle) !== -1;
            });

            list.innerHTML = '';

            if (!shown.length) {
                var empty = document.createElement('div');

                empty.className = 'catComboEmpty';
                empty.textContent = 'No matching category';
                list.appendChild(empty);
                activeIndex = -1;
            } else {
                shown.forEach(function (option, index) {
                    var node = document.createElement('div');

                    node.className = 'catComboOption' + (option.value === '' ? ' is-none' : '');
                    node.textContent = option.value === '' ? 'Select Category' : option.text;
                    node.setAttribute('role', 'option');
                    node.setAttribute('data-index', String(index));
                    list.appendChild(node);
                });

                var current = Array.prototype.indexOf.call(shown, select.options[select.selectedIndex]);

                activeIndex = needle === '' && current >= 0 ? current : 0;
                markActive();
            }

            list.hidden = false;
            input.setAttribute('aria-expanded', 'true');
        }

        function choose(option) {
            if (!option) {
                return;
            }

            select.value = option.value;
            closeList();
            select.dispatchEvent(new Event('change', { bubbles: true }));
            input.blur();
        }

        input.addEventListener('focus', function () {
            if (select.disabled) {
                return;
            }

            input.select();
            renderList('');
        });

        input.addEventListener('input', function () {
            if (select.disabled) {
                return;
            }

            renderList(input.value);
        });

        input.addEventListener('keydown', function (event) {
            if (select.disabled) {
                return;
            }

            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();

                if (list.hidden) {
                    renderList(input.value === categoryLabel(select) ? '' : input.value);
                    return;
                }

                if (!shown.length) {
                    return;
                }

                activeIndex = event.key === 'ArrowDown'
                    ? Math.min(activeIndex + 1, shown.length - 1)
                    : Math.max(activeIndex - 1, 0);
                markActive();
                return;
            }

            if (event.key === 'Enter') {
                event.preventDefault();

                if (!list.hidden && shown.length) {
                    choose(shown[activeIndex >= 0 ? activeIndex : 0]);
                }

                return;
            }

            if (event.key === 'Escape') {
                closeList();
                syncCategoryCombo(select);
                input.blur();
            }
        });

        input.addEventListener('blur', function () {
            window.setTimeout(function () {
                closeList();
                syncCategoryCombo(select);
            }, 0);
        });

        list.addEventListener('mousedown', function (event) {
            var node = event.target.closest('.catComboOption');

            event.preventDefault();

            if (node) {
                choose(shown[parseInt(node.getAttribute('data-index'), 10)]);
            }
        });

        syncCategoryCombo(select);
    }

    function enhanceCategorySelects(root) {
        (root || document).querySelectorAll('.categorySelect').forEach(enhanceCategorySelect);
    }

    function addRowAfter(row, table) {
        row.insertAdjacentHTML('afterend', buildItemRow());

        var newRow = row.nextElementSibling;

        if (!newRow) {
            return;
        }

        newRow._rowId = generateRowId();
        updateFooterTotals(table);

        var nameField = newRow.querySelector('.itemNameInput');

        if (nameField) {
            nameField.focus();
        }
    }

    function resizeItemNameField(field) {
        if (!field || (!field.classList.contains('itemNameInput') && !field.classList.contains('itemDescriptionInput'))) {
            return;
        }

        field.style.height = 'auto';
        field.style.height = field.scrollHeight + 'px';
    }

    function resizeAllItemNameFields(root) {
        var scope = root || document;

        scope.querySelectorAll('.itemNameInput, .itemDescriptionInput').forEach(resizeItemNameField);
    }

    function generateRowId() {
        if (window.crypto && typeof window.crypto.randomUUID === 'function') {
            return window.crypto.randomUUID();
        }

        return 'r' + Date.now().toString(36) + Math.random().toString(36).slice(2, 10);
    }

    function buildItemRow() {
        var rateCell;

        if (hideFinancials) {
            rateCell = '<td class="manager-hidden">&nbsp;</td>' +
                '<td class="manager-hidden">&nbsp;</td>' +
                '<td class="manager-hidden">&nbsp;</td>';
        } else if (isVendorMode) {
            rateCell = '<td><div class="inpBx"><input type="text" placeholder="Rate" class="txtfld itemRateInput"/></div></td>' +
                '<td><div class="inpBx"><input type="text" placeholder="Amt" class="txtfld itemAmtInput" readonly/></div></td>' +
                '<td>&nbsp;</td>';
        } else {
            rateCell = '<td class="manager-hidden"><div class="inpBx"><input type="text" placeholder="" class="txtfld itemRateInput"/></div></td>' +
                '<td class="manager-hidden"><div class="inpBx"><input type="text" placeholder="" class="txtfld itemAmtInput" readonly/></div></td>' +
                '<td class="manager-hidden">&nbsp;</td>';
        }

        return (
            '<tr class="item-row">' +
                '<td><div class="itemRowLead">' +
                    '<span class="itemDragHandle no-print" draggable="true" title="Drag to reorder row" aria-label="Drag to reorder row"></span>' +
                    '<div class="inpBx itemNameWrap">' +
                    '<textarea rows="1" placeholder="" class="txtfld itemNameInput" autocomplete="off"></textarea>' +
                    '<div class="itemSuggestList"></div>' +
                '</div></div></td>' +
                '<td><div class="inpBx"><textarea rows="1" placeholder="" class="txtfld itemDescriptionInput"></textarea></div></td>' +
                '<td><div class="inpBx"><input type="text" placeholder="" class="txtfld"/></div></td>' +
                '<td><div class="inpBx"><input type="text" placeholder="" class="txtfld itemSqftInput"/></div></td>' +
                '<td><div class="inpBx"><input type="text" placeholder="" class="txtfld itemQtyInput"/></div></td>' +
                (dayColumnVisible ? dayCellHtml() : '') +
                rateCell +
                '<td class="no-print"><span class="closeBtn" title="Delete Row">Close</span></td>' +
            '</tr>'
        );
    }

    function getRowAllFields(row) {
        var cells = row.querySelectorAll('td');

        return {
            name: row.querySelector('.itemNameInput'),
            description: row.querySelector('.itemDescriptionInput'),
            size: cells[2] ? cells[2].querySelector('.txtfld') : null,
            sqft: row.querySelector('.itemSqftInput'),
            qty: row.querySelector('.itemQtyInput'),
            day: row.querySelector('.itemDayInput'),
            rate: row.querySelector('.itemRateInput'),
            amt: row.querySelector('.itemAmtInput')
        };
    }

    function getRowFields(row) {
        return {
            name: row.querySelector('.itemNameInput'),
            sqft: row.querySelector('.itemSqftInput'),
            qty: row.querySelector('.itemQtyInput'),
            rate: row.querySelector('.itemRateInput'),
            amt: row.querySelector('.itemAmtInput')
        };
    }

    function getRowAmount(row) {
        var amtInput = row.querySelector('.itemAmtInput');

        return amtInput ? parseAmount(amtInput.value) : 0;
    }

    function isCalcFieldActive(value) {
        var raw = String(value || '').trim();

        return raw !== '' && raw !== '~';
    }

    function parseAmountOrDefault(value, defaultValue) {
        var raw = String(value || '').trim();

        if (raw === '' || raw === '~') {
            return defaultValue;
        }

        var num = parseAmount(raw);

        return num;
    }

    function dayCellHtml() {
        return '<td class="dayCell"><div class="inpBx"><input type="text" placeholder="" class="txtfld itemDayInput"/></div></td>';
    }

    function dayHeadHtml() {
        return '<th class="dayHeadCell" style="width: 4%;">DAY <span class="removeDayBtn no-print" title="Remove Day column">×</span></th>';
    }

    function groupColspan() {
        return dayColumnVisible ? 8 : 7;
    }

    function fullColspan() {
        return dayColumnVisible ? 10 : 9;
    }

    function estimateNeedsDayColumn(data) {
        if (!data || typeof data !== 'object') {
            return false;
        }

        if (data.dayColumnVisible) {
            return true;
        }

        if (!Array.isArray(data.groups)) {
            return false;
        }

        return data.groups.some(function (group) {
            return Array.isArray(group.items) && group.items.some(function (item) {
                return isCalcFieldActive(item && item.day);
            });
        });
    }

    function syncDayColumn(table) {
        if (!table) {
            return;
        }

        var headRow = table.querySelector('thead tr');

        if (headRow) {
            var dayHead = headRow.querySelector('.dayHeadCell');

            if (dayColumnVisible && !dayHead) {
                var qtyHead = headRow.querySelector('.qtyHeadCell');

                if (qtyHead) {
                    qtyHead.insertAdjacentHTML('afterend', dayHeadHtml());
                }
            } else if (!dayColumnVisible && dayHead) {
                dayHead.remove();
            }
        }

        table.querySelectorAll('tr.item-row').forEach(function (row) {
            var dayCell = row.querySelector('.dayCell');

            if (dayColumnVisible && !dayCell) {
                var qtyInput = row.querySelector('.itemQtyInput');
                var qtyCell = qtyInput ? qtyInput.closest('td') : null;

                if (qtyCell) {
                    qtyCell.insertAdjacentHTML('afterend', dayCellHtml());
                }
            } else if (!dayColumnVisible && dayCell) {
                dayCell.remove();
            }
        });

        var groupSpan = groupColspan();
        var fullSpan = fullColspan();

        table.querySelectorAll('tbody.estimate-group').forEach(function (group) {
            var head = group.querySelector(':scope > tr:first-child > th');
            var addCell = group.querySelector('tr.add-row-tr > td');

            if (head) {
                head.colSpan = groupSpan;
            }

            if (addCell) {
                addCell.colSpan = fullSpan;
            }
        });

        table.querySelectorAll('tbody.add-group-row > tr > th, tbody.add-group-row > tr > td').forEach(function (cell) {
            cell.colSpan = fullSpan;
        });

        table.querySelectorAll('tbody.tbdy-footer > tr:first-child > th:last-child').forEach(function (cell) {
            cell.colSpan = dayColumnVisible ? 6 : 5;
        });

        table.querySelectorAll('.amount-label').forEach(function (cell) {
            cell.colSpan = dayColumnVisible ? 4 : 3;
        });

        var addDayBtn = table.querySelector('.addDayBtn');

        if (addDayBtn) {
            addDayBtn.classList.toggle('is-hidden', dayColumnVisible);
        }
    }

    function setDayColumn(table, visible) {
        dayColumnVisible = !!visible;
        syncDayColumn(table);

        table.querySelectorAll('tr.item-row').forEach(function (row) {
            calculateRowAmount(row);
        });

        updateFooterTotals(table);
        scheduleSave(table);
    }

    function calculateRowAmount(row) {
        var sqftInput = row.querySelector('.itemSqftInput');
        var qtyInput = row.querySelector('.itemQtyInput');
        var rateInput = row.querySelector('.itemRateInput');
        var amtInput = row.querySelector('.itemAmtInput');

        if (!sqftInput || !qtyInput || !rateInput || !amtInput) {
            return 0;
        }

        var sqftRaw = String(sqftInput.value || '').trim();
        var qtyRaw = String(qtyInput.value || '').trim();
        var rateRaw = String(rateInput.value || '').trim();
        var dayInput = dayColumnVisible ? row.querySelector('.itemDayInput') : null;
        var dayRaw = dayInput ? String(dayInput.value || '').trim() : '';
        var dayActive = dayColumnVisible && isCalcFieldActive(dayRaw);

        if (!isCalcFieldActive(sqftRaw) && !isCalcFieldActive(qtyRaw) && !isCalcFieldActive(rateRaw) && !dayActive) {
            amtInput.value = '';
            return 0;
        }

        var sqft = parseAmountOrDefault(sqftInput.value, 1);
        var qty = parseAmountOrDefault(qtyInput.value, 1);

        if (isVendorMode && !isCalcFieldActive(rateRaw)) {
            amtInput.value = '';
            return 0;
        }

        var rate = parseAmountOrDefault(rateInput.value, 1);
        var day = dayColumnVisible ? parseAmountOrDefault(dayRaw, 1) : 1;
        var amount = sqft * qty * rate * day;

        amtInput.value = formatAmount(amount);
        return amount;
    }

    function updateGroupSubtotal(group) {
        var total = 0;

        group.querySelectorAll('tr.item-row').forEach(function (row) {
            total += getRowAmount(row);
        });

        var subtotalEl = group.querySelector('.group-subtotal');

        if (subtotalEl) {
            subtotalEl.textContent = formatAmount(total);
        }

        return total;
    }

    function updateDiscountRowVisibility(table, discount) {
        var discountRow = table.querySelector('.discount-row');
        var subtotalRow = table.querySelector('.subtotal-row');
        var wordsEl = table.querySelector('.amount-in-words');
        var addDiscountBtn = table.querySelector('.addDiscountBtn');
        var hasDiscount = discount > 0 || discountEditing;

        if (discountRow) {
            discountRow.classList.toggle('is-hidden', !hasDiscount);
        }

        if (subtotalRow) {
            subtotalRow.classList.toggle('is-hidden', !hasDiscount);
        }

        if (wordsEl) {
            wordsEl.rowSpan = hasDiscount ? 5 : 3;
        }

        if (addDiscountBtn) {
            addDiscountBtn.classList.toggle('is-hidden', hasDiscount);
        }
    }

    function showDiscountRow(table) {
        var discountRow = table.querySelector('.discount-row');
        var discountInput = table.querySelector('.discountInput');

        discountEditing = true;
        updateDiscountRowVisibility(table, parseAmount(discountInput ? discountInput.value : 0));

        if (discountInput) {
            discountInput.focus();
            discountInput.select();
        }
    }

    function calculateEstimateTotals(table) {
        var estimateTotal = 0;

        table.querySelectorAll('tbody.estimate-group').forEach(function (group) {
            group.querySelectorAll('tr.item-row').forEach(function (row) {
                calculateRowAmount(row);
            });
            estimateTotal += updateGroupSubtotal(group);
        });

        var discountInput = table.querySelector('.discountInput');
        var discount = discountInput ? parseAmount(discountInput.value) : parseAmount(savedDiscount);
        var subTotal = Math.max(0, estimateTotal - discount);
        var gst = Math.round(subTotal * GST_RATE);

        return {
            estimateTotal: estimateTotal,
            discount: discount,
            subTotal: subTotal,
            gst: gst,
            grandTotal: subTotal + gst
        };
    }

    function updateFooterTotals(table, shouldSave) {
        var totals = calculateEstimateTotals(table);

        var totalEl = table.querySelector('.estimate-total');
        var subTotalEl = table.querySelector('.estimate-subtotal');
        var gstEl = table.querySelector('.estimate-gst');
        var grandTotalEl = table.querySelector('.estimate-grand-total');
        var wordsEl = table.querySelector('.amount-in-words');

        if (totalEl) {
            totalEl.textContent = formatAmount(totals.estimateTotal);
        }

        if (subTotalEl) {
            subTotalEl.textContent = formatAmount(totals.subTotal);
        }

        if (gstEl) {
            gstEl.textContent = formatAmount(totals.gst);
        }

        if (grandTotalEl) {
            grandTotalEl.textContent = formatAmount(totals.grandTotal);
        }

        if (wordsEl) {
            wordsEl.textContent = numberToWordsIndian(totals.grandTotal);
        }

        updateDiscountRowVisibility(table, totals.discount);

        if (shouldSave !== false) {
            scheduleSave(table);
        }
    }

    function stripSelectedItem(item) {
        if (!item) {
            return null;
        }

        var stripped = {};

        if (item.id) {
            stripped.id = item.id;
        }

        if (item.item_name) {
            stripped.item_name = item.item_name;
        }

        if (item.unit) {
            stripped.unit = item.unit;
        }

        return Object.keys(stripped).length ? stripped : null;
    }

    function collectState(table) {
        var groups = [];

        table.querySelectorAll('tbody.estimate-group').forEach(function (group) {
            var select = group.querySelector('.categorySelect');
            var items = [];

            group.querySelectorAll('tr.item-row').forEach(function (row) {
                var fields = getRowAllFields(row);

                if (!row._rowId) {
                    row._rowId = generateRowId();
                }

                var item = {
                    rowId: row._rowId,
                    name: fields.name ? fields.name.value : '',
                    description: fields.description ? fields.description.value : '',
                    size: fields.size ? fields.size.value : '',
                    qty: fields.qty ? fields.qty.value : '',
                    unit: fields.sqft ? fields.sqft.value : '',
                    day: fields.day ? fields.day.value : ''
                };

                if (!hideFinancials) {
                    item.rate = fields.rate ? fields.rate.value : '';
                }

                if (row._selectedItem) {
                    item.selectedItem = hideFinancials
                        ? stripSelectedItem(row._selectedItem)
                        : row._selectedItem;
                }

                items.push(item);
            });

            groups.push({
                categoryId: select ? select.value : '',
                items: items
            });
        });

        var discountInput = table.querySelector('.discountInput');
        var discount = discountInput ? discountInput.value : savedDiscount;

        var state = {
            rateMode: isVendorMode ? 'b2v' : rateMode,
            header: {
                projectType: headerFieldValue('.projectTypeInput', 'projectType'),
                companyName: headerFieldValue('.companyNameInput', 'companyName'),
                organisationAddress: headerFieldValue('.organisationAddressInput', 'organisationAddress'),
                projectOwner: headerFieldValue('.projectOwnerInput', 'projectOwner'),
                eventDate: headerFieldValue('.eventDateInput', 'eventDate'),
                quotationDate: headerFieldValue('.quotationDateInput', 'quotationDate')
            },
            groups: groups,
            dayColumnVisible: dayColumnVisible
        };

        if (!hideFinancials) {
            state.discount = discount;
            state.discountVisible = discountEditing || parseAmount(discount) > 0;
        }

        return state;
    }

    function hasSavableItems(state) {
        if (!state || !Array.isArray(state.groups)) {
            return false;
        }

        return state.groups.some(function (group) {
            if (!Array.isArray(group.items)) {
                return false;
            }

            return group.items.some(function (item) {
                return ['name', 'description', 'size', 'qty', 'unit', 'rate', 'day'].some(function (field) {
                    return String(item[field] || '').trim() !== '';
                });
            });
        });
    }

    function fillItemRow(row, itemData) {
        var fields = getRowAllFields(row);
        var data = itemData || {};

        // Preserve a stable identity for this row across saves/reloads. If the loaded
        // data already carries a rowId (from a previous save), reuse it so this specific
        // row keeps its own rate/catalog binding even if other rows are added, removed,
        // or reordered around it. Otherwise (brand new row, or legacy data saved before
        // rowId existed) generate a fresh one now.
        row._rowId = data.rowId || row._rowId || generateRowId();

        if (fields.name) {
            fields.name.value = data.name || '';
            resizeItemNameField(fields.name);
        }

        if (fields.description) {
            fields.description.value = data.description || '';
            resizeItemNameField(fields.description);
        }

        if (fields.size) {
            fields.size.value = data.size || '';
        }

        if (fields.sqft) {
            fields.sqft.value = data.unit || '';
        }

        if (fields.qty) {
            fields.qty.value = data.qty || '';
        }

        if (fields.day) {
            fields.day.value = data.day || '';
        }

        if (fields.rate && !hideFinancials) {
            if (isVendorMode) {
                fields.rate.value = data.rate != null ? String(data.rate) : '';
            } else {
                fields.rate.value = data.rate || '';
            }
        }

        if (data.selectedItem) {
            row._selectedItem = hideFinancials
                ? stripSelectedItem(data.selectedItem)
                : data.selectedItem;
        } else {
            row._selectedItem = null;
        }

        row._b2vRate = resolveB2vRateFromData(data);
    }

    function resolveB2vRateFromData(data) {
        if (!data || typeof data !== 'object') {
            return '';
        }

        if (data.b2vRate !== undefined && data.b2vRate !== null && String(data.b2vRate).trim() !== '') {
            return String(data.b2vRate).trim();
        }

        if (data.selectedItem && data.selectedItem.b2v_rate !== undefined
            && data.selectedItem.b2v_rate !== null
            && String(data.selectedItem.b2v_rate).trim() !== '') {
            return String(data.selectedItem.b2v_rate).trim();
        }

        if (isVendorMode && data.rate !== undefined && data.rate !== null && String(data.rate).trim() !== '') {
            return String(data.rate).trim();
        }

        return '';
    }

    function buildEstimateGroupFromData(groupData) {
        var items = groupData && Array.isArray(groupData.items) && groupData.items.length
            ? groupData.items
            : [{}];
        var rowsHtml = items.map(function () {
            return buildItemRow();
        }).join('');
        var subtotalCellClass = hideFinancials ? 'manager-hidden' : '';

        var tbody = document.createElement('tbody');
        tbody.className = 'estimate-group';
        tbody.innerHTML =
            '<tr>' +
                '<th colspan="' + groupColspan() + '">' + buildGroupHeaderHtml() + '</th>' +
                '<th class="' + subtotalCellClass + '"><div class="secHdrT2"><span class="tclr02 group-subtotal">0</span></div></th>' +
                '<th class="no-print"><span class="closeBtnGroup" title="Delete Group">Close</span></th>' +
            '</tr>' +
            rowsHtml +
            '<tr class="add-row-tr no-print">' +
                '<td colspan="' + fullColspan() + '">' +
                    '<div class="adRowBtnBx">' +
                        '<span class="addRowBtn">Add Row</span>' +
                    '</div>' +
                '</td>' +
            '</tr>';

        var select = tbody.querySelector('.categorySelect');

        if (select && groupData && groupData.categoryId) {
            select.value = groupData.categoryId;
        }

        var itemRows = tbody.querySelectorAll('tr.item-row');

        items.forEach(function (item, index) {
            fillItemRow(itemRows[index], item);
        });

        return tbody;
    }

    function applyState(data, table) {
        if (!data || !Object.keys(data).length) {
            return;
        }

        estimateData = data;
        isRestoring = true;
        dayColumnVisible = estimateNeedsDayColumn(data);

        try {
            if (data.header) {
                setHeaderFieldValue('.projectTypeInput', data.header.projectType);
                setHeaderFieldValue('.companyNameInput', data.header.companyName);
                setHeaderFieldValue('.organisationAddressInput', data.header.organisationAddress);
                setHeaderFieldValue('.projectOwnerInput', data.header.projectOwner);
                setHeaderFieldValue('.eventDateInput', data.header.eventDate);
                setHeaderFieldValue('.quotationDateInput', data.header.quotationDate);
            }

            discountEditing = !!data.discountVisible;
            savedDiscount = data.discount || '0';

            var discountInput = table.querySelector('.discountInput');

            if (discountInput) {
                discountInput.value = data.discount || '0';
            }

            if (data.groups && data.groups.length) {
                table.querySelectorAll('tbody.estimate-group').forEach(function (group) {
                    group.remove();
                });

                var addGroupRow = getAddGroupRow(table);

                data.groups.forEach(function (groupData) {
                    table.insertBefore(buildEstimateGroupFromData(groupData), addGroupRow);
                });
            }

            setRateMode(data.rateMode || (isVendorMode ? 'b2v' : 'd2c'), table, false);
            syncDayColumn(table);
            if (isVendorMode) {
                normalizeVendorRequirementRows(table);
            } else {
                updateFooterTotals(table, false);
            }
            updateDocumentTitle();
        } finally {
            isRestoring = false;
            hasUnsavedChanges = false;
        }
    }

    function isReadOnly() {
        return isLocked || isSpectator;
    }

    function getEditStorageKey(id) {
        return (appConfig.editTokenPrefix || 'estimateEditToken:') + id;
    }

    function storeEditToken(id, token) {
        if (!id || !token) {
            return;
        }

        try {
            sessionStorage.setItem(getEditStorageKey(id), token);
        } catch (err) {}
    }

    function getStoredEditToken(id) {
        if (!id) {
            return '';
        }

        try {
            return sessionStorage.getItem(getEditStorageKey(id)) || '';
        } catch (err) {
            return '';
        }
    }

    function clearStoredEditToken(id) {
        if (!id) {
            return;
        }

        try {
            sessionStorage.removeItem(getEditStorageKey(id));
        } catch (err) {}
    }

    function hideSpectatorBanner() {
        var banner = document.querySelector('.estimateSpectatorBanner');

        if (banner) {
            banner.classList.add('is-hidden');
        }
    }

    function showLiveStatus(message) {
        var el = document.querySelector('.estimateLiveStatus');

        if (!el) {
            return;
        }

        el.textContent = message;
        el.classList.remove('is-hidden');
    }

    function stopLivePolling() {
        if (livePollTimer) {
            clearInterval(livePollTimer);
            livePollTimer = null;
        }
    }

    function stopEditHeartbeat() {
        if (editHeartbeatTimer) {
            clearInterval(editHeartbeatTimer);
            editHeartbeatTimer = null;
        }
    }

    function startEditHeartbeat(table) {
        stopEditHeartbeat();

        if (!estimateId || !editToken || isSpectator) {
            return;
        }

        editHeartbeatTimer = setInterval(function () {
            fetch(getAppPath(appConfig.acquireEditApi || 'api/acquire_edit.php'), {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    id: estimateId,
                    edit_token: editToken
                })
            })
                .then(function (response) {
                    return response.text().then(function (text) {
                        var result = null;

                        try {
                            result = text ? JSON.parse(text) : null;
                        } catch (err) {
                            result = null;
                        }

                        return { ok: response.ok, result: result };
                    });
                })
                .then(function (payload) {
                    if (!payload.ok || !payload.result || !payload.result.success) {
                        return;
                    }

                    if (payload.result.edit_token) {
                        editToken = payload.result.edit_token;
                        storeEditToken(estimateId, editToken);
                    }
                })
                .catch(function () {});
        }, EDIT_HEARTBEAT_MS);
    }

    function releaseEditLock() {
        if (!estimateId || !editToken || isSpectator) {
            return;
        }

        var payload = JSON.stringify({
            id: estimateId,
            edit_token: editToken,
            _token: appConfig.csrfToken || ''
        });

        if (navigator.sendBeacon) {
            navigator.sendBeacon(getAppPath(appConfig.releaseEditApi || 'api/release_edit.php'), new Blob([payload], { type: 'application/json' }));
            return;
        }

        fetch(getAppPath(appConfig.releaseEditApi || 'api/release_edit.php'), {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json'
            },
            body: payload,
            keepalive: true
        }).catch(function () {});
    }

    function applyRemoteEstimate(data, updatedAt, table) {
        if (!data) {
            return;
        }

        isRestoring = true;

        try {
            applyState(data, table);

            if (updatedAt) {
                expectedUpdatedAt = updatedAt;
            }
        } finally {
            isRestoring = false;
            hasUnsavedChanges = false;
        }

        showLiveStatus('Updated with latest changes.');
    }

    function pollLiveEstimate(table) {
        if (!estimateId || !isSpectator) {
            return;
        }

        fetch(getAppPath((appConfig.getApi || 'api/get_estimate.php') + '?id=' + encodeURIComponent(estimateId)), {
            credentials: 'same-origin'
        })
            .then(function (response) {
                return response.text().then(function (text) {
                    var result = null;

                    try {
                        result = text ? JSON.parse(text) : null;
                    } catch (err) {
                        result = null;
                    }

                    return { ok: response.ok, result: result };
                });
            })
            .then(function (payload) {
                if (!payload.ok || !payload.result || !payload.result.success) {
                    return;
                }

                if (payload.result.is_locked && !isLocked) {
                    isLocked = true;
                    setLockedUI(true);
                }

                if (payload.result.updated_at && payload.result.updated_at !== expectedUpdatedAt) {
                    applyRemoteEstimate(payload.result.data, payload.result.updated_at, table);
                }
            })
            .catch(function () {});
    }

    function startLivePolling(table) {
        stopLivePolling();

        if (!estimateId || !isSpectator) {
            return;
        }

        pollLiveEstimate(table);
        livePollTimer = setInterval(function () {
            pollLiveEstimate(table);
        }, LIVE_POLL_MS);
    }

    function enableEditMode(table) {
        isSpectator = false;
        hasUnsavedChanges = false;
        hideSpectatorBanner();
        stopLivePolling();
        setLockedUI(isLocked);
        startEditHeartbeat(table);
        setSaveStatus('hidden');
    }

    function isForceViewMode() {
        return /(?:^|[?&])view=1(?:&|$)/.test(window.location.search);
    }

    function tryRestoreEditSession(table) {
        if (!estimateId || !isSpectator || isLocked) {
            if (isSpectator && estimateId && !isLocked) {
                startLivePolling(table);
            }

            return;
        }

        if (isForceViewMode()) {
            startLivePolling(table);
            return;
        }

        var storedToken = getStoredEditToken(estimateId) || editToken;

        if (!storedToken) {
            startLivePolling(table);
            return;
        }

        fetch(getAppPath(appConfig.acquireEditApi || 'api/acquire_edit.php'), {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                id: estimateId,
                edit_token: storedToken
            })
        })
            .then(function (response) {
                return response.text().then(function (text) {
                    var result = null;

                    try {
                        result = text ? JSON.parse(text) : null;
                    } catch (err) {
                        result = null;
                    }

                    return { ok: response.ok, status: response.status, result: result };
                });
            })
            .then(function (payload) {
                if (payload.ok && payload.result && payload.result.success) {
                    editToken = payload.result.edit_token || storedToken;
                    storeEditToken(estimateId, editToken);
                    enableEditMode(table);
                    return;
                }

                if (payload.status === 423) {
                    clearStoredEditToken(estimateId);
                }

                startLivePolling(table);
            })
            .catch(function () {
                startLivePolling(table);
            });
    }

    function startEditingEstimate(table) {
        if (!estimateId || isLocked) {
            return;
        }

        fetch(getAppPath(appConfig.acquireEditApi || 'api/acquire_edit.php'), {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                id: estimateId,
                edit_token: ''
            })
        })
            .then(function (response) {
                return response.text().then(function (text) {
                    var result = null;

                    try {
                        result = text ? JSON.parse(text) : null;
                    } catch (err) {
                        result = null;
                    }

                    return { ok: response.ok, status: response.status, result: result };
                });
            })
            .then(function (payload) {
                if (!payload.ok || !payload.result || !payload.result.success) {
                    var message = payload.result && payload.result.error
                        ? payload.result.error
                        : 'Could not start editing. Someone else may be editing this quotation.';

                    showLiveStatus(message);
                    return;
                }

                editToken = payload.result.edit_token || '';
                storeEditToken(estimateId, editToken);
                enableEditMode(table);
            })
            .catch(function () {
                showLiveStatus('Could not start editing. Please try again.');
            });
    }

    function getAppPath(path) {
        var base = String(estimateAppBase || '').replace(/\/+$/, '');
        var cleanPath = String(path || '').replace(/^\/+/, '');

        if (!base) {
            return '/' + cleanPath;
        }

        return base + '/' + cleanPath;
    }

    function getEstimatePageUrl(id) {
        var page = appConfig.pageFile || 'index.php';

        return id
            ? getAppPath(page + '?id=' + encodeURIComponent(id))
            : getAppPath(page);
    }

    function getSaveStatusEl() {
        if (!saveStatusEl) {
            saveStatusEl = document.querySelector('.estimateSaveStatus');
        }

        return saveStatusEl;
    }

    function setSaveStatus(state, message) {
        var el = getSaveStatusEl();

        if (!el) {
            return;
        }

        if (saveStatusTimer) {
            clearTimeout(saveStatusTimer);
            saveStatusTimer = null;
        }

        el.classList.remove('is-saving', 'is-saved', 'is-error', 'is-hidden');

        if (state === 'hidden' || state === 'idle') {
            el.classList.add('is-hidden');
            el.textContent = '';
            el.setAttribute('aria-hidden', 'true');
            return;
        }

        el.removeAttribute('aria-hidden');

        if (state === 'saving') {
            el.classList.add('is-saving');
            el.textContent = message || 'Saving...';
            return;
        }

        if (state === 'saved') {
            el.classList.add('is-saved');
            el.textContent = message || 'Saved';
            saveStatusTimer = setTimeout(function () {
                setSaveStatus('hidden');
            }, 2500);
            return;
        }

        if (state === 'error') {
            el.classList.add('is-error');
            el.textContent = message || 'Save failed. Your changes may not be saved.';
        }
    }

    function getSaveErrorMessage(status, result) {
        if (status === 504) {
            return 'Save failed — server timeout (504). Please try again.';
        }

        if (status >= 500) {
            return 'Save failed — server error (' + status + '). Please try again.';
        }

        if (result && result.error) {
            return 'Save failed — ' + result.error;
        }

        return 'Save failed. Your changes may not be saved.';
    }

    function updateEstimateUrl(id) {
        history.replaceState(null, '', getEstimatePageUrl(id));
    }

    function handleSaveResponse(result) {
        if (!result || !result.success) {
            return;
        }

        if (result.deleted) {
            clearStoredEditToken(estimateId);
            estimateId = '';
            editToken = '';
            updateEstimateUrl('');
            document.dispatchEvent(new CustomEvent('estimate:saved', { detail: { id: '', quotation_number: '' } }));
            return;
        }

        if (result.skipped) {
            return;
        }

        if (result.id) {
            estimateId = result.id;
            updateEstimateUrl(estimateId);
            updateCreateVendorButton();
        }

        if (result.quotation_number) {
            var numberEl = document.querySelector('.quotationNumber');

            if (numberEl) {
                numberEl.textContent = result.quotation_number;
                numberEl.hidden = false;
            }
        }

        if (result.edit_token) {
            editToken = result.edit_token;
            storeEditToken(estimateId, editToken);
            startEditHeartbeat(document.querySelector('.frmTable table'));
        }

        if (result.updated_at) {
            expectedUpdatedAt = result.updated_at;
        }

        if (result.id) {
            document.dispatchEvent(new CustomEvent('estimate:saved', {
                detail: { id: result.id, quotation_number: result.quotation_number || '' }
            }));
        }
    }

    document.addEventListener('estimate:updated-at', function (event) {
        var value = event && event.detail ? event.detail.updated_at : '';

        if (value) {
            expectedUpdatedAt = value;
        }
    });

    function saveEstimate(table, isConflictRetry) {
        if (!saveEnabled || isRestoring || isReadOnly()) {
            return;
        }

        if (!hasUnsavedChanges && estimateId) {
            setSaveStatus('hidden');
            return;
        }

        if (saveInFlight) {
            saveQueuedTable = table;
            return;
        }

        var state = collectState(table);
        var hasItems = hasSavableItems(state);

        if (!hasItems && !estimateId) {
            setSaveStatus('hidden');
            return;
        }

        var grandTotalEl = table.querySelector('.estimate-grand-total');
        var grandTotal = grandTotalEl
            ? parseAmount(grandTotalEl.textContent)
            : calculateEstimateTotals(table).grandTotal;
        var requestId = ++saveRequestId;

        saveInFlight = true;
        setSaveStatus('saving', 'Saving...');

        var payload = {
            id: estimateId,
            data: state,
            company_name: state.header.companyName,
            project_type: state.header.projectType,
            edit_token: editToken,
            expected_updated_at: expectedUpdatedAt
        };

        if (!hideFinancials) {
            payload.grand_total = grandTotal;
        }

        fetch(getAppPath(appConfig.saveApi || 'api/save_estimate.php'), {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(payload)
        })
            .then(function (response) {
                return response.text().then(function (text) {
                    var result = null;

                    try {
                        result = text ? JSON.parse(text) : null;
                    } catch (err) {
                        result = null;
                    }

                    return {
                        ok: response.ok,
                        status: response.status,
                        result: result
                    };
                });
            })
            .then(function (payload) {
                if (requestId !== saveRequestId) {
                    return;
                }

                if (!payload.ok || !payload.result || !payload.result.success) {
                    if (payload.status === 409) {
                        hasUnsavedChanges = true;

                        if (!isConflictRetry && payload.result.updated_at) {
                            expectedUpdatedAt = payload.result.updated_at;
                            saveInFlight = false;
                            saveEstimate(table, true);
                            return;
                        }

                        if (isSpectator) {
                            pollLiveEstimate(table);
                        }
                    }

                    saveInFlight = false;
                    flushQueuedSave();
                    setSaveStatus('error', getSaveErrorMessage(payload.status, payload.result));
                    return;
                }

                handleSaveResponse(payload.result);

                if (payload.result.skipped) {
                    hasUnsavedChanges = false;
                    saveInFlight = false;
                    flushQueuedSave();
                    setSaveStatus('hidden');
                    return;
                }

                hasUnsavedChanges = false;
                saveInFlight = false;
                flushQueuedSave();
                setSaveStatus('saved', 'Saved');
            })
            .catch(function () {
                if (requestId !== saveRequestId) {
                    return;
                }

                saveInFlight = false;
                flushQueuedSave();
                setSaveStatus('error', 'Save failed — network error. Please check your connection.');
            });
    }

    function flushQueuedSave() {
        if (!saveQueuedTable) {
            return;
        }

        var table = saveQueuedTable;
        saveQueuedTable = null;

        if (hasUnsavedChanges) {
            saveEstimate(table);
        }
    }

    function scheduleSave(table) {
        if (!saveEnabled || isRestoring || isReadOnly()) {
            return;
        }

        hasUnsavedChanges = true;

        if (saveTimer) {
            clearTimeout(saveTimer);
        }

        setSaveStatus('saving', 'Saving...');

        saveTimer = setTimeout(function () {
            saveEstimate(table);
        }, 500);
    }

    function getActiveItemRate(item) {
        if (hideFinancials || !item) {
            return '';
        }

        if (rateMode === 'b2v') {
            return item.b2v_rate || '';
        }

        if (rateMode === 'd2c') {
            return item.d2c_rate || '';
        }

        return item.b2b_rate || '';
    }

    function updateRateToggleUI() {
        document.querySelectorAll('.rateToggleBtn').forEach(function (button) {
            button.classList.toggle('is-active', button.getAttribute('data-rate-mode') === rateMode);
        });
    }

    function refreshSelectedItemRates(table) {
        if (hideFinancials || !table) {
            return;
        }

        table.querySelectorAll('tr.item-row').forEach(function (row) {
            var rateInput = row.querySelector('.itemRateInput');

            if (!rateInput) {
                return;
            }

            var catalogRate = row._selectedItem ? getActiveItemRate(row._selectedItem) : '';

            if (catalogRate !== '') {
                rateInput.value = catalogRate;
            }

            calculateRowAmount(row);
        });

        updateFooterTotals(table);
    }

    function setRateMode(mode, table, applyToRates) {
        if (mode === 'b2v') {
            rateMode = 'b2v';
        } else {
            rateMode = mode === 'd2c' ? 'd2c' : 'b2b';
        }
        updateRateToggleUI();

        // applyToRates defaults to true only for explicit user-initiated mode switches
        // (the toggle button click). When loading/syncing state from the server, the
        // rate fields already hold the authoritative saved rate for each row -- forcing
        // a catalog-rate refresh here would silently discard any manually edited rate
        // (and then auto-save that wrong value right back to the server).
        if (applyToRates === false) {
            return;
        }

        refreshSelectedItemRates(table);
        scheduleSave(table);
    }

    function recalculateFromRow(row, table) {
        calculateRowAmount(row);
        updateFooterTotals(table);
    }

    var suggestTimer = null;
    var activeSuggestInput = null;
    var suggestRequestId = 0;

    function closeAllSuggestLists() {
        document.querySelectorAll('.itemSuggestList.is-open').forEach(function (list) {
            list.classList.remove('is-open');
            list.innerHTML = '';
        });
        activeSuggestInput = null;
    }

    function categoryRecord(categoryId) {
        var key = String(categoryId);

        for (var i = 0; i < categories.length; i++) {
            if (String(categories[i].id) === key) {
                return categories[i];
            }
        }

        return null;
    }

    function categorySortValue(categoryId) {
        var record = categoryRecord(categoryId);

        if (!record) {
            return 1000000;
        }

        return record.sort != null ? Number(record.sort) : 0;
    }

    function findGroupByCategory(table, categoryId) {
        var found = null;
        var key = String(categoryId);

        table.querySelectorAll('tbody.estimate-group').forEach(function (group) {
            if (found) {
                return;
            }

            var select = group.querySelector('.categorySelect');

            if (select && String(select.value) === key) {
                found = group;
            }
        });

        return found;
    }

    function insertGroupInOrder(table, group, categoryId) {
        var sort = categorySortValue(categoryId);
        var groups = table.querySelectorAll('tbody.estimate-group');
        var before = null;

        groups.forEach(function (existing) {
            if (before) {
                return;
            }

            var select = existing.querySelector('.categorySelect');
            var existingId = select ? select.value : '';

            if (existingId !== '' && categorySortValue(existingId) > sort) {
                before = existing;
            }
        });

        if (!before) {
            groups.forEach(function (existing) {
                if (before) {
                    return;
                }

                var select = existing.querySelector('.categorySelect');

                if (select && select.value === '') {
                    before = existing;
                }
            });
        }

        var addGroupRow = getAddGroupRow(table);

        if (before) {
            table.insertBefore(group, before);
        } else if (addGroupRow) {
            table.insertBefore(group, addGroupRow);
        }
    }

    function rowHasContent(row) {
        var name = row.querySelector('.itemNameInput');

        return !!row._selectedItem || (name && String(name.value || '').trim() !== '');
    }

    function placeItemInCategory(row, item, table) {
        var record = item && item.category_id ? categoryRecord(item.category_id) : null;

        if (!record || !table) {
            return;
        }

        var target = findGroupByCategory(table, record.id);
        var fresh = false;

        if (!target) {
            target = buildEstimateGroup();
            var select = target.querySelector('.categorySelect');

            if (select) {
                select.value = String(record.id);
            }

            insertGroupInOrder(table, target, record.id);
            fresh = true;
        }

        var source = row.closest('tbody.estimate-group');

        if (source !== target) {
            var addRowTr = target.querySelector('tr.add-row-tr');

            if (addRowTr) {
                addRowTr.parentNode.insertBefore(row, addRowTr);
            }

            if (fresh) {
                target.querySelectorAll('tr.item-row').forEach(function (other) {
                    if (other !== row && !rowHasContent(other)) {
                        other.remove();
                    }
                });
            }

            if (source) {
                var content = false;

                source.querySelectorAll('tr.item-row').forEach(function (other) {
                    if (rowHasContent(other)) {
                        content = true;
                    }
                });

                var sourceSelect = source.querySelector('.categorySelect');
                var sourceCategory = sourceSelect ? String(sourceSelect.value || '') : '';

                if (!content && sourceCategory === '') {
                    source.remove();
                } else if (!source.querySelector('tr.item-row')) {
                    addRow(source, table);
                }
            }
        }

        updateFooterTotals(table);
    }

    function applyItemSelection(row, item, table) {
        var fields = getRowFields(row);

        if (!fields.name) {
            return;
        }

        fields.name.value = (item.item_name || '').toUpperCase();
        resizeItemNameField(fields.name);

        if (!hideFinancials && fields.rate) {
            fields.rate.value = getActiveItemRate(item);
        }

        row._selectedItem = hideFinancials ? stripSelectedItem(item) : item;
        row._b2vRate = (item.b2v_rate !== undefined && item.b2v_rate !== null && String(item.b2v_rate).trim() !== '')
            ? String(item.b2v_rate).trim()
            : '';

        if (isVendorMode && row._selectedItem && typeof row._selectedItem === 'object') {
            row._selectedItem.b2v_rate = row._b2vRate;
            delete row._selectedItem.b2b_rate;
            delete row._selectedItem.d2c_rate;
        }

        recalculateFromRow(row, table);
        placeItemInCategory(row, item, table);
    }

    function renderSuggestList(listEl, items) {
        if (!items.length) {
            listEl.classList.remove('is-open');
            listEl.innerHTML = '';
            return;
        }

        var html = '';

        items.forEach(function (item) {
            html +=
                '<button type="button" class="itemSuggestOption" data-item-id="' + item.id + '" title="' + escapeAttr(item.item_name) + '">' +
                    escapeHtml(item.item_name) +
                    (item.category_name ? '<span class="itemSuggestMeta">' + escapeHtml(item.category_name) + '</span>' : '') +
                '</button>';
        });

        listEl.innerHTML = html;
        listEl.classList.add('is-open');

        listEl.querySelectorAll('.itemSuggestOption').forEach(function (option, index) {
            option._itemData = items[index];
        });
    }

    function fetchItemSuggestions(input) {
        var query = input.value.trim();
        var wrap = input.closest('.itemNameWrap');
        var listEl = wrap ? wrap.querySelector('.itemSuggestList') : null;
        var requestId = ++suggestRequestId;

        if (!listEl) {
            return;
        }

        if (query === '') {
            listEl.classList.remove('is-open');
            listEl.innerHTML = '';
            return;
        }

        var searchUrl = getAppPath(appConfig.searchItemsApi || 'api/search_items.php') + '?q=' + encodeURIComponent(query);

        if (appConfig.searchItemsMode) {
            searchUrl += '&mode=' + encodeURIComponent(appConfig.searchItemsMode);
        }

        fetch(searchUrl)
            .then(function (response) {
                return response.json();
            })
            .then(function (items) {
                if (requestId !== suggestRequestId || activeSuggestInput !== input) {
                    return;
                }

                if (!Array.isArray(items)) {
                    renderSuggestList(listEl, []);
                    return;
                }

                renderSuggestList(listEl, items);
            })
            .catch(function () {
                if (requestId === suggestRequestId) {
                    renderSuggestList(listEl, []);
                }
            });
    }

    function handleItemNameInput(input) {
        if (isReadOnly()) {
            return;
        }

        resizeItemNameField(input);

        var row = input.closest('tr.item-row');

        if (row && row._selectedItem) {
            var linkedName = String(row._selectedItem.item_name || '').toUpperCase();
            var currentName = String(input.value || '').toUpperCase();

            if (currentName !== linkedName) {
                row._selectedItem = null;
            }
        }

        activeSuggestInput = input;

        if (suggestTimer) {
            clearTimeout(suggestTimer);
        }

        suggestTimer = setTimeout(function () {
            fetchItemSuggestions(input);
        }, 250);
    }

    function buildGroupHeaderHtml() {
        var vendorCheckbox = appConfig.enableVendorCheckbox !== false
            ? '<label class="vendorGroupSelect no-print" title="Include this category in vendor requirement">' +
                '<input type="checkbox" class="vendorGroupCheckbox">' +
                '<span class="vendorGroupSelectLabel">Vendor</span>' +
              '</label>'
            : '';

        return '<div class="secHdrT1">' +
            '<span class="groupDragHandle no-print" draggable="true" title="Drag to reorder group" aria-label="Drag to reorder group"></span>' +
            vendorCheckbox +
            buildCategorySelect() +
            '</div>';
    }

    function buildEstimateGroup() {
        var subtotalCellClass = hideFinancials ? 'manager-hidden' : '';
        var tbody = document.createElement('tbody');
        tbody.className = 'estimate-group';
        tbody.innerHTML =
            '<tr>' +
                '<th colspan="' + groupColspan() + '">' + buildGroupHeaderHtml() + '</th>' +
                '<th class="' + subtotalCellClass + '"><div class="secHdrT2"><span class="tclr02 group-subtotal">0</span></div></th>' +
                '<th class="no-print"><span class="closeBtnGroup" title="Delete Group">Close</span></th>' +
            '</tr>' +
            buildItemRow() +
            '<tr class="add-row-tr no-print">' +
                '<td colspan="' + fullColspan() + '">' +
                    '<div class="adRowBtnBx">' +
                        '<span class="addRowBtn">Add Row</span>' +
                    '</div>' +
                '</td>' +
            '</tr>';

        return tbody;
    }

    function getAddGroupRow(table) {
        return table.querySelector('tbody.add-group-row');
    }

    function addGroup(table) {
        var addGroupRow = getAddGroupRow(table);

        if (!addGroupRow) {
            return;
        }

        table.insertBefore(buildEstimateGroup(), addGroupRow);
        updateFooterTotals(table);
    }

    function addRow(groupTbody, table) {
        var addRowTr = groupTbody.querySelector('tr.add-row-tr');

        if (!addRowTr) {
            return;
        }

        addRowTr.insertAdjacentHTML('beforebegin', buildItemRow());
        var newRow = addRowTr.previousElementSibling;

        if (newRow) {
            newRow._rowId = generateRowId();
        }

        updateFooterTotals(table);
    }

    function removeRow(row, table) {
        var groupTbody = row.closest('tbody.estimate-group');

        if (!groupTbody) {
            return;
        }

        var itemRows = groupTbody.querySelectorAll('tr.item-row');

        if (itemRows.length <= 1) {
            return;
        }

        row.remove();
        updateFooterTotals(table);
    }

    function removeGroup(groupTbody, table) {
        var groups = table.querySelectorAll('tbody.estimate-group');

        if (groups.length <= 1) {
            return;
        }

        groupTbody.remove();
        updateFooterTotals(table);
    }

    var draggedGroup = null;
    var draggedItemRow = null;

    function clearGroupDropIndicators(table) {
        table.querySelectorAll('tbody.estimate-group').forEach(function (group) {
            group.classList.remove('is-drop-before', 'is-drop-after');
        });

        var addGroupRow = getAddGroupRow(table);

        if (addGroupRow) {
            addGroupRow.classList.remove('is-drop-target');
        }
    }

    function finishGroupDrag(table) {
        if (draggedGroup) {
            draggedGroup.classList.remove('is-dragging');
            draggedGroup = null;
        }

        clearGroupDropIndicators(table);
    }

    function clearItemDropIndicators(group) {
        if (!group) {
            return;
        }

        group.querySelectorAll('tr.item-row').forEach(function (row) {
            row.classList.remove('is-drop-before', 'is-drop-after');
        });

        var addRowTr = group.querySelector('tr.add-row-tr');

        if (addRowTr) {
            addRowTr.classList.remove('is-drop-target');
        }
    }

    function finishItemDrag() {
        if (!draggedItemRow) {
            return;
        }

        var group = draggedItemRow.closest('tbody.estimate-group');

        draggedItemRow.classList.remove('is-dragging');
        clearItemDropIndicators(group);
        draggedItemRow = null;
    }

    function reorderItemRow(dragged, target, insertBefore, group) {
        var rows = Array.prototype.slice.call(group.querySelectorAll('tr.item-row'));
        var fromIndex = rows.indexOf(dragged);
        var toIndex = rows.indexOf(target);

        if (fromIndex < 0 || toIndex < 0 || fromIndex === toIndex) {
            return false;
        }

        rows.splice(fromIndex, 1);
        toIndex = rows.indexOf(target);

        if (!insertBefore) {
            toIndex += 1;
        }

        rows.splice(toIndex, 0, dragged);

        var addRowTr = group.querySelector('tr.add-row-tr');

        rows.forEach(function (row) {
            group.insertBefore(row, addRowTr);
        });

        return true;
    }

    function moveItemRowToEnd(dragged, group) {
        var addRowTr = group.querySelector('tr.add-row-tr');

        if (!addRowTr || !dragged) {
            return false;
        }

        group.insertBefore(dragged, addRowTr);
        return true;
    }

    function reorderEstimateGroup(dragged, target, insertBefore, table) {
        var groups = Array.prototype.slice.call(table.querySelectorAll('tbody.estimate-group'));
        var fromIndex = groups.indexOf(dragged);
        var toIndex = groups.indexOf(target);

        if (fromIndex < 0 || toIndex < 0 || fromIndex === toIndex) {
            return false;
        }

        groups.splice(fromIndex, 1);
        toIndex = groups.indexOf(target);

        if (!insertBefore) {
            toIndex += 1;
        }

        groups.splice(toIndex, 0, dragged);

        var addGroupRow = getAddGroupRow(table);

        groups.forEach(function (group) {
            table.insertBefore(group, addGroupRow);
        });

        return true;
    }

    function moveEstimateGroupToEnd(dragged, table) {
        var addGroupRow = getAddGroupRow(table);

        if (!addGroupRow || !dragged) {
            return false;
        }

        table.insertBefore(dragged, addGroupRow);
        return true;
    }

    function initGroupDragDrop(table) {
        table.addEventListener('dragstart', function (event) {
            if (isReadOnly()) {
                event.preventDefault();
                return;
            }

            var groupHandle = event.target.closest('.groupDragHandle');

            if (groupHandle) {
                draggedGroup = groupHandle.closest('tbody.estimate-group');

                if (!draggedGroup) {
                    return;
                }

                event.dataTransfer.effectAllowed = 'move';
                event.dataTransfer.setData('text/plain', 'estimate-group');
                draggedGroup.classList.add('is-dragging');
                return;
            }

            var itemHandle = event.target.closest('.itemDragHandle');

            if (!itemHandle) {
                return;
            }

            draggedItemRow = itemHandle.closest('tr.item-row');

            if (!draggedItemRow) {
                return;
            }

            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', 'estimate-item-row');
            draggedItemRow.classList.add('is-dragging');
        });

        table.addEventListener('dragover', function (event) {
            if (isReadOnly()) {
                return;
            }

            if (draggedItemRow) {
                var sourceGroup = draggedItemRow.closest('tbody.estimate-group');
                var targetRow = event.target.closest('tr.item-row');
                var addRowTr = event.target.closest('tr.add-row-tr');
                var targetGroup = targetRow
                    ? targetRow.closest('tbody.estimate-group')
                    : (addRowTr ? addRowTr.closest('tbody.estimate-group') : null);

                if (!sourceGroup || !targetGroup || sourceGroup !== targetGroup) {
                    return;
                }

                event.preventDefault();
                event.dataTransfer.dropEffect = 'move';
                clearItemDropIndicators(sourceGroup);

                if (addRowTr) {
                    addRowTr.classList.add('is-drop-target');
                    return;
                }

                if (!targetRow || targetRow === draggedItemRow) {
                    return;
                }

                var rowRect = targetRow.getBoundingClientRect();
                var insertBefore = event.clientY < rowRect.top + rowRect.height / 2;

                targetRow.classList.add(insertBefore ? 'is-drop-before' : 'is-drop-after');
                return;
            }

            if (!draggedGroup) {
                return;
            }

            var targetGroup = event.target.closest('tbody.estimate-group');
            var addGroupRow = event.target.closest('tbody.add-group-row');

            if (!targetGroup && !addGroupRow) {
                return;
            }

            event.preventDefault();
            event.dataTransfer.dropEffect = 'move';
            clearGroupDropIndicators(table);

            if (addGroupRow) {
                addGroupRow.classList.add('is-drop-target');
                return;
            }

            if (targetGroup === draggedGroup) {
                return;
            }

            var rect = targetGroup.getBoundingClientRect();
            var insertBefore = event.clientY < rect.top + rect.height / 2;

            targetGroup.classList.add(insertBefore ? 'is-drop-before' : 'is-drop-after');
        });

        table.addEventListener('drop', function (event) {
            if (isReadOnly()) {
                return;
            }

            if (draggedItemRow) {
                event.preventDefault();

                var sourceGroup = draggedItemRow.closest('tbody.estimate-group');
                var targetRow = event.target.closest('tr.item-row');
                var addRowTr = event.target.closest('tr.add-row-tr');
                var moved = false;

                if (addRowTr && addRowTr.closest('tbody.estimate-group') === sourceGroup) {
                    moved = moveItemRowToEnd(draggedItemRow, sourceGroup);
                } else if (targetRow && targetRow !== draggedItemRow && targetRow.closest('tbody.estimate-group') === sourceGroup) {
                    var rowRect = targetRow.getBoundingClientRect();
                    var insertBefore = event.clientY < rowRect.top + rowRect.height / 2;
                    moved = reorderItemRow(draggedItemRow, targetRow, insertBefore, sourceGroup);
                }

                finishItemDrag();

                if (moved) {
                    scheduleSave(table);
                }

                return;
            }

            if (!draggedGroup) {
                return;
            }

            event.preventDefault();

            var targetGroup = event.target.closest('tbody.estimate-group');
            var addGroupRow = event.target.closest('tbody.add-group-row');
            var moved = false;

            if (addGroupRow) {
                moved = moveEstimateGroupToEnd(draggedGroup, table);
            } else if (targetGroup && targetGroup !== draggedGroup) {
                var rect = targetGroup.getBoundingClientRect();
                var insertBefore = event.clientY < rect.top + rect.height / 2;
                moved = reorderEstimateGroup(draggedGroup, targetGroup, insertBefore, table);
            }

            finishGroupDrag(table);

            if (moved) {
                scheduleSave(table);
            }
        });

        table.addEventListener('dragend', function () {
            finishGroupDrag(table);
            finishItemDrag();
        });
    }

    function sanitizeTitlePart(text) {
        return String(text || '')
            .trim()
            .replace(/[\\/:*?"<>|]/g, '')
            .replace(/\s+/g, ' ');
    }

    function getDocumentTitle() {
        var companyInput = document.querySelector('.companyNameInput');
        var companyName = companyInput ? sanitizeTitlePart(companyInput.value) : '';

        if (!companyName) {
            return DEFAULT_DOCUMENT_TITLE;
        }

        return DEFAULT_DOCUMENT_TITLE + ' ' + companyName;
    }

    function updateDocumentTitle() {
        document.title = getDocumentTitle();
    }

    function syncB2vRatesFromEnrichedEstimateData(table) {
        var itemsByName = {};

        (estimateData.groups || []).forEach(function (group) {
            (group.items || []).forEach(function (item) {
                var key = String(item.name || '').toUpperCase().replace(/\s+/g, ' ').trim();

                if (key && item.b2vRate != null && String(item.b2vRate).trim() !== '') {
                    itemsByName[key] = String(item.b2vRate).trim();
                }
            });
        });

        table.querySelectorAll('tr.item-row').forEach(function (row) {
            if (row._b2vRate !== undefined && row._b2vRate !== null && String(row._b2vRate).trim() !== '') {
                return;
            }

            var nameInput = row.querySelector('.itemNameInput');
            var key = nameInput ? String(nameInput.value || '').toUpperCase().replace(/\s+/g, ' ').trim() : '';

            if (key && Object.prototype.hasOwnProperty.call(itemsByName, key)) {
                row._b2vRate = itemsByName[key];
            }
        });
    }

    function normalizeVendorRequirementRows(table) {
        if (!isVendorMode || !table) {
            return;
        }

        var ratesByName = {};

        (estimateData.groups || []).forEach(function (group) {
            (group.items || []).forEach(function (item) {
                var key = String(item.name || '').toUpperCase().replace(/\s+/g, ' ').trim();
                var rate = item.rate != null ? String(item.rate).trim() : '';

                if (key && rate !== '') {
                    ratesByName[key] = rate;
                }
            });
        });

        table.querySelectorAll('tr.item-row').forEach(function (row) {
            var rateInput = row.querySelector('.itemRateInput');
            var nameInput = row.querySelector('.itemNameInput');
            var key = nameInput ? String(nameInput.value || '').toUpperCase().replace(/\s+/g, ' ').trim() : '';
            var b2v = '';

            if (key && Object.prototype.hasOwnProperty.call(ratesByName, key)) {
                b2v = ratesByName[key];
            } else {
                b2v = getB2vRateForRow(row);
            }

            if (rateInput) {
                rateInput.value = b2v;
            }

            row._b2vRate = b2v;

            if (row._selectedItem && typeof row._selectedItem === 'object') {
                row._selectedItem.b2v_rate = b2v;
                delete row._selectedItem.b2b_rate;
                delete row._selectedItem.d2c_rate;
            }

            calculateRowAmount(row);
        });

        updateFooterTotals(table, false);
    }

    function getB2vRateForRow(row) {
        if (!row) {
            return '';
        }

        if (row._b2vRate !== undefined && row._b2vRate !== null && String(row._b2vRate).trim() !== '') {
            return String(row._b2vRate).trim();
        }

        if (row._selectedItem && row._selectedItem.b2v_rate !== undefined
            && row._selectedItem.b2v_rate !== null
            && String(row._selectedItem.b2v_rate).trim() !== '') {
            return String(row._selectedItem.b2v_rate).trim();
        }

        if (isVendorMode) {
            var rateInput = row.querySelector('.itemRateInput');

            if (rateInput && String(rateInput.value || '').trim() !== '') {
                return String(rateInput.value).trim();
            }
        }

        return '';
    }

    var CALCULATOR_COST_PADDING = 1.15;
    var calculatorSessionAdditionalCost = 0;
    var calculatorSessionTempB2v = {};

    function getCalculatorRowKey(row) {
        if (!row._rowId) {
            row._rowId = generateRowId();
        }

        return row._rowId;
    }

    function getCatalogB2vRateForRow(row) {
        return getB2vRateForRow(row);
    }

    function getEffectiveB2vRateForCalculator(row) {
        var key = getCalculatorRowKey(row);
        var temp = calculatorSessionTempB2v[key];

        if (temp !== undefined && temp !== null && String(temp).trim() !== '') {
            return String(temp).trim();
        }

        return getCatalogB2vRateForRow(row);
    }

    function getCalculatorAdditionalCost() {
        var input = document.querySelector('.estimateCalculatorAdditionalInput');

        if (!input) {
            return calculatorSessionAdditionalCost;
        }

        return parseAmount(input.value);
    }

    function calculatorLineHasValues(row) {
        var fields = getRowAllFields(row);
        var name = fields.name ? String(fields.name.value || '').trim() : '';
        var sqft = fields.sqft ? String(fields.sqft.value || '').trim() : '';
        var qty = fields.qty ? String(fields.qty.value || '').trim() : '';
        var rate = fields.rate ? String(fields.rate.value || '').trim() : '';

        return name !== '' || sqft !== '' || qty !== '' || rate !== '';
    }

    function calculateCalculatorLineCost(row) {
        if (!calculatorLineHasValues(row)) {
            return 0;
        }

        var fields = getRowAllFields(row);
        var sqftInput = fields.sqft;
        var qtyInput = fields.qty;

        if (!sqftInput || !qtyInput) {
            return 0;
        }

        var b2vRate = parseAmount(getEffectiveB2vRateForCalculator(row));

        if (b2vRate <= 0) {
            return 0;
        }

        var sqft = parseAmountOrDefault(sqftInput.value, 1);
        var qty = parseAmountOrDefault(qtyInput.value, 1);

        return sqft * qty * b2vRate;
    }

    function buildCalculatorSnapshot(table) {
        var lines = [];
        var catalogCost = 0;

        table.querySelectorAll('tbody.estimate-group').forEach(function (group) {
            group.querySelectorAll('tr.item-row').forEach(function (row) {
                if (!calculatorLineHasValues(row)) {
                    return;
                }

                calculateRowAmount(row);

                var fields = getRowAllFields(row);
                var rowKey = getCalculatorRowKey(row);
                var catalogB2vRate = getCatalogB2vRateForRow(row);
                var effectiveB2vRate = getEffectiveB2vRateForCalculator(row);
                var missingB2v = parseAmount(catalogB2vRate) <= 0;
                var lineRevenue = getRowAmount(row);
                var lineCost = calculateCalculatorLineCost(row);

                catalogCost += lineCost;

                lines.push({
                    rowKey: rowKey,
                    name: fields.name ? String(fields.name.value || '').trim() : '',
                    unit: fields.sqft ? String(fields.sqft.value || '').trim() : '',
                    qty: fields.qty ? String(fields.qty.value || '').trim() : '',
                    catalogB2vRate: catalogB2vRate,
                    effectiveB2vRate: effectiveB2vRate,
                    missingB2v: missingB2v,
                    lineCost: lineCost,
                    lineRevenue: lineRevenue
                });
            });
        });

        var totals = calculateEstimateTotals(table);

        return {
            lines: lines,
            revenue: totals.estimateTotal,
            catalogCost: catalogCost
        };
    }

    function applyCalculatorSummary(modal, snapshot) {
        var additionalCost = getCalculatorAdditionalCost();
        var effectiveCost = (snapshot.catalogCost + additionalCost) * CALCULATOR_COST_PADDING;
        var profit = snapshot.revenue - effectiveCost;
        var hasPricedLines = snapshot.lines.some(function (line) {
            return line.lineRevenue > 0 || line.lineCost > 0;
        });

        calculatorSessionAdditionalCost = additionalCost;

        var revenueEl = modal.querySelector('.estimateCalculatorRevenue');
        var b2vCostEl = modal.querySelector('.estimateCalculatorB2vCost');
        var profitEl = modal.querySelector('.estimateCalculatorProfit');
        var emptyNote = modal.querySelector('.estimateCalculatorEmptyNote');

        if (revenueEl) {
            revenueEl.textContent = formatAmount(snapshot.revenue);
        }

        if (b2vCostEl) {
            b2vCostEl.textContent = formatAmount(snapshot.catalogCost);
        }

        if (profitEl) {
            profitEl.textContent = formatAmount(profit);
            profitEl.classList.toggle('is-negative', profit < 0);
        }

        if (emptyNote) {
            emptyNote.classList.toggle('is-hidden', hasPricedLines);
        }
    }

    function renderCalculatorMissingList(modal, snapshot) {
        var wrap = modal.querySelector('.estimateCalculatorMissingWrap');
        var listEl = modal.querySelector('.estimateCalculatorMissingList');

        if (!wrap || !listEl) {
            return;
        }

        var missing = snapshot.lines.filter(function (line) {
            return line.missingB2v;
        });

        if (!missing.length) {
            wrap.classList.add('is-hidden');
            listEl.innerHTML = '';
            return;
        }

        wrap.classList.remove('is-hidden');
        listEl.innerHTML = missing.map(function (line) {
            var label = line.name !== '' ? line.name : '(Unnamed item)';
            return '<li>' + escapeHtml(label) + '</li>';
        }).join('');
    }

    function renderCalculatorTableBody(modal, snapshot) {
        var tbody = modal.querySelector('.estimateCalculatorTableBody');

        if (!tbody) {
            return;
        }

        var html = '';

        snapshot.lines.forEach(function (line) {
            var rowClass = line.missingB2v ? ' class="is-missing-b2v"' : '';
            var b2vCell = '';

            if (line.missingB2v) {
                var tempValue = calculatorSessionTempB2v[line.rowKey] !== undefined
                    ? escapeAttr(String(calculatorSessionTempB2v[line.rowKey]))
                    : '';
                b2vCell =
                    '<input type="text" class="estimateCalculatorTempB2vInput estimateCalculatorField" ' +
                    'data-row-key="' + escapeAttr(line.rowKey) + '" ' +
                    'value="' + tempValue + '" placeholder="Temp rate" inputmode="decimal" autocomplete="off">';
            } else {
                b2vCell = escapeHtml(line.effectiveB2vRate !== '' ? line.effectiveB2vRate : '—');
            }

            html +=
                '<tr data-row-key="' + escapeAttr(line.rowKey) + '"' + rowClass + '>' +
                    '<td>' + escapeHtml(line.name || '—') + '</td>' +
                    '<td>' + escapeHtml(line.unit || '—') + '</td>' +
                    '<td>' + escapeHtml(line.qty || '—') + '</td>' +
                    '<td>' + b2vCell + '</td>' +
                    '<td class="estimateCalculatorLineCost">' + escapeHtml(formatAmount(line.lineCost)) + '</td>' +
                    '<td>' + escapeHtml(formatAmount(line.lineRevenue)) + '</td>' +
                '</tr>';
        });

        tbody.innerHTML = html;
    }

    function syncCalculatorLineCosts(modal, snapshot) {
        snapshot.lines.forEach(function (line) {
            var row = modal.querySelector('tr[data-row-key="' + line.rowKey + '"]');

            if (!row) {
                return;
            }

            var costCell = row.querySelector('.estimateCalculatorLineCost');

            if (costCell) {
                costCell.textContent = formatAmount(line.lineCost);
            }
        });
    }

    function updateProfitCalculatorTotals(table) {
        var modal = document.getElementById('estimateCalculatorModal');

        if (!modal || !table) {
            return;
        }

        var snapshot = buildCalculatorSnapshot(table);

        applyCalculatorSummary(modal, snapshot);
        renderCalculatorMissingList(modal, snapshot);
        syncCalculatorLineCosts(modal, snapshot);
    }

    function renderProfitCalculator(table) {
        var modal = document.getElementById('estimateCalculatorModal');

        if (!modal || !table) {
            return;
        }

        var snapshot = buildCalculatorSnapshot(table);

        applyCalculatorSummary(modal, snapshot);
        renderCalculatorMissingList(modal, snapshot);
        renderCalculatorTableBody(modal, snapshot);
    }

    function closeProfitCalculator() {
        var modal = document.getElementById('estimateCalculatorModal');

        if (!modal) {
            return;
        }

        modal.classList.add('is-hidden');
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('estimate-calculator-open');
    }

    function openProfitCalculator(table) {
        var modal = document.getElementById('estimateCalculatorModal');

        if (!modal || !table) {
            return;
        }

        var additionalInput = modal.querySelector('.estimateCalculatorAdditionalInput');

        if (additionalInput) {
            additionalInput.readOnly = false;
            additionalInput.disabled = false;
            additionalInput.value = calculatorSessionAdditionalCost > 0
                ? String(calculatorSessionAdditionalCost)
                : '0';
        }

        renderProfitCalculator(table);
        modal.classList.remove('is-hidden');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('estimate-calculator-open');
    }

    function bindProfitCalculator(table) {
        if (!isAdmin) {
            return;
        }

        var modal = document.getElementById('estimateCalculatorModal');
        var openBtn = document.querySelector('.estimateCalculatorBtn');

        if (!modal || !openBtn) {
            return;
        }

        openBtn.addEventListener('click', function () {
            openProfitCalculator(table);
        });

        modal.querySelectorAll('[data-calculator-close]').forEach(function (el) {
            el.addEventListener('click', function () {
                closeProfitCalculator();
            });
        });

        var recalcBtn = modal.querySelector('.estimateCalculatorRecalcBtn');

        if (recalcBtn) {
            recalcBtn.addEventListener('click', function () {
                renderProfitCalculator(table);
            });
        }

        var additionalInput = modal.querySelector('.estimateCalculatorAdditionalInput');

        if (additionalInput) {
            additionalInput.addEventListener('input', function () {
                updateProfitCalculatorTotals(table);
            });
        }

        modal.addEventListener('input', function (event) {
            if (!event.target.matches('.estimateCalculatorTempB2vInput')) {
                return;
            }

            var rowKey = event.target.getAttribute('data-row-key');

            if (!rowKey) {
                return;
            }

            calculatorSessionTempB2v[rowKey] = event.target.value;
            updateProfitCalculatorTotals(table);
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !modal.classList.contains('is-hidden')) {
                closeProfitCalculator();
            }
        });
    }

    function collectVendorRequirementPayload(table) {
        var state = collectState(table);
        var groups = [];

        table.querySelectorAll('tbody.estimate-group').forEach(function (group) {
            var checkbox = group.querySelector('.vendorGroupCheckbox');

            if (!checkbox || !checkbox.checked) {
                return;
            }

            var select = group.querySelector('.categorySelect');
            var items = [];

            group.querySelectorAll('tr.item-row').forEach(function (row) {
                var fields = getRowAllFields(row);
                var name = fields.name ? fields.name.value.trim() : '';
                var description = fields.description ? fields.description.value.trim() : '';
                var size = fields.size ? fields.size.value.trim() : '';
                var sqft = fields.sqft ? fields.sqft.value.trim() : '';
                var qty = fields.qty ? fields.qty.value.trim() : '';
                var rate = getB2vRateForRow(row).trim();

                if (name === '' && description === '' && size === '' && sqft === '' && qty === '' && rate === '') {
                    return;
                }

                items.push({
                    name: fields.name ? fields.name.value : '',
                    description: fields.description ? fields.description.value : '',
                    size: fields.size ? fields.size.value : '',
                    unit: fields.sqft ? fields.sqft.value : '',
                    qty: fields.qty ? fields.qty.value : '',
                    rate: rate,
                    selectedItem: row._selectedItem && typeof row._selectedItem === 'object'
                        ? {
                            id: row._selectedItem.id,
                            item_name: row._selectedItem.item_name || (fields.name ? fields.name.value : ''),
                            unit: row._selectedItem.unit || '',
                            b2v_rate: rate
                        }
                        : null
                });
            });

            if (items.length) {
                groups.push({
                    categoryId: select ? select.value : '',
                    items: items
                });
            }
        });

        return {
            rateMode: 'b2v',
            header: state.header,
            groups: groups,
            discount: '0',
            discountVisible: false
        };
    }

    function appendCsrf(form) {
        if (!appConfig.csrfToken) {
            return;
        }

        var csrf = document.createElement('input');
        csrf.type = 'hidden';
        csrf.name = '_token';
        csrf.value = appConfig.csrfToken;
        form.appendChild(csrf);
    }

    function openVendorRequirementForm(data) {
        var form = document.createElement('form');
        form.method = 'POST';
        form.action = getAppPath(appConfig.vendorPage || 'vendor_requirement.php');
        form.target = '_blank';
        appendCsrf(form);

        var input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'data';
        input.value = JSON.stringify(data);
        form.appendChild(input);
        document.body.appendChild(form);
        form.submit();
        document.body.removeChild(form);
    }

    function submitVendorRequirement(table) {
        syncB2vRatesFromEnrichedEstimateData(table);

        var payload = collectVendorRequirementPayload(table);

        if (!payload.groups.length) {
            window.alert('Select at least one category using the Vendor checkbox, then try again.');
            return;
        }

        openVendorRequirementForm(payload);
    }

    function exportVendorRequirement(table) {
        var state = collectState(table);

        if (!hasSavableItems(state)) {
            window.alert('Add at least one item before exporting.');
            return;
        }

        var form = document.createElement('form');
        form.method = 'POST';
        form.action = getAppPath(appConfig.exportVendorApi || 'api/export_vendor_requirement.php');
        form.target = '_blank';
        appendCsrf(form);

        var input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'data';
        input.value = JSON.stringify(state);
        form.appendChild(input);
        document.body.appendChild(form);
        form.submit();
        document.body.removeChild(form);
    }

    function updateCreateVendorButton() {
        var btn = document.querySelector('.estimateCreateVendorBtn');

        if (!btn) {
            return;
        }

        btn.disabled = !estimateId;
    }

    function bindOrganisationPicker() {
        var input = document.querySelector('.orgPicker .companyNameInput');
        var picker = input ? input.closest('.orgPicker') : null;

        if (!input || !picker) {
            return;
        }

        var list = picker.querySelector('.orgPickerList');
        var addButton = picker.querySelector('.orgPickerAdd');
        var dialog = document.getElementById('orgDialog');
        var form = document.getElementById('orgDialogForm');
        var parties = Array.isArray(window.estimateParties) ? window.estimateParties.slice() : [];
        var committed = input.value || '';
        var activeIndex = -1;

        function partyMatches(party, query) {
            return String(party.name || '').toLowerCase().indexOf(query) !== -1;
        }

        function findParty(name) {
            var query = String(name || '').trim().toLowerCase();

            if (!query) {
                return null;
            }

            return parties.find(function (party) {
                return String(party.name || '').trim().toLowerCase() === query;
            }) || null;
        }

        function visibleParties() {
            var query = input.value.trim().toLowerCase();

            return parties.filter(function (party) {
                return query === '' || partyMatches(party, query);
            });
        }

        function closeList() {
            if (list) {
                list.hidden = true;
            }

            input.setAttribute('aria-expanded', 'false');
            activeIndex = -1;
        }

        function renderList() {
            if (!list || isReadOnly()) {
                closeList();
                return;
            }

            var rows = visibleParties();
            list.innerHTML = '';
            activeIndex = -1;

            if (!rows.length) {
                closeList();
                return;
            }

            rows.forEach(function (party, index) {
                var button = document.createElement('button');
                button.type = 'button';
                button.className = 'orgPickerOption';
                button.textContent = party.name;
                button.addEventListener('mousedown', function (event) {
                    event.preventDefault();
                    chooseParty(party);
                });
                button.addEventListener('mouseenter', function () {
                    activeIndex = index;
                    markActive();
                });
                list.appendChild(button);
            });

            list.hidden = false;
            input.setAttribute('aria-expanded', 'true');
        }

        function markActive() {
            if (!list) {
                return;
            }

            list.querySelectorAll('.orgPickerOption').forEach(function (button, index) {
                button.classList.toggle('is-active', index === activeIndex);
            });
        }

        function chooseParty(party) {
            input.value = party.name;
            committed = party.name;
            closeList();

            if (party.address) {
                var address = document.querySelector('.organisationAddressInput');

                if (address && !isReadOnly()) {
                    address.value = party.address;
                }
            }

            updateDocumentTitle();

            // Lets the Details card follow the organisation (its contact people).
            document.dispatchEvent(new CustomEvent('estimate:party-changed', {
                detail: { id: party.id || '', name: party.name || '' }
            }));

            var tableEl = document.querySelector('.frmTable table');

            if (tableEl) {
                scheduleSave(tableEl);
            }
        }

        function suggestShortName(name) {
            return String(name || '').trim().replace(/\s+/g, ' ').slice(0, 64);
        }

        input.addEventListener('focus', function () {
            renderList();
        });

        input.addEventListener('input', function () {
            updateDocumentTitle();
            renderList();
        });

        input.addEventListener('keydown', function (event) {
            var options = list ? list.querySelectorAll('.orgPickerOption') : [];

            if (event.key === 'ArrowDown' && options.length) {
                event.preventDefault();
                activeIndex = Math.min(activeIndex + 1, options.length - 1);
                markActive();
                return;
            }

            if (event.key === 'ArrowUp' && options.length) {
                event.preventDefault();
                activeIndex = Math.max(activeIndex - 1, 0);
                markActive();
                return;
            }

            if (event.key === 'Enter' && !list.hidden && options.length) {
                event.preventDefault();
                var index = activeIndex >= 0 ? activeIndex : 0;
                var rows = visibleParties();

                if (rows[index]) {
                    chooseParty(rows[index]);
                }
                return;
            }

            if (event.key === 'Escape') {
                closeList();
            }
        });

        input.addEventListener('blur', function () {
            window.setTimeout(function () {
                var exact = findParty(input.value);

                if (exact) {
                    if (input.value !== exact.name || committed !== exact.name) {
                        chooseParty(exact);
                    } else {
                        closeList();
                    }
                    return;
                }

                input.value = committed;
                closeList();
                updateDocumentTitle();
            }, 0);
        });

        document.addEventListener('mousedown', function (event) {
            if (!picker.contains(event.target)) {
                closeList();
            }
        });

        if (!dialog || !form || !addButton) {
            return;
        }

        var nameInput = form.querySelector('[name="business_name"]');
        var shortInput = form.querySelector('[name="business_shortname"]');
        var addressInput = form.querySelector('[name="current_address"]');
        var errorEl = form.querySelector('.orgDialogError');
        var shortTouched = false;

        function showDialogError(message) {
            errorEl.textContent = message;
            errorEl.hidden = !message;
        }

        function closeDialog() {
            dialog.hidden = true;
            showDialogError('');
        }

        addButton.addEventListener('click', function () {
            if (isReadOnly()) {
                return;
            }

            closeList();
            shortTouched = false;
            form.reset();
            showDialogError('');
            dialog.hidden = false;
            nameInput.focus();
        });

        nameInput.addEventListener('input', function () {
            if (!shortTouched) {
                shortInput.value = suggestShortName(nameInput.value);
            }
        });

        shortInput.addEventListener('input', function () {
            shortTouched = shortInput.value.trim() !== '';
        });

        form.querySelector('.orgDialogCancel').addEventListener('click', closeDialog);

        dialog.addEventListener('mousedown', function (event) {
            if (event.target === dialog) {
                closeDialog();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !dialog.hidden) {
                closeDialog();
            }
        });

        form.addEventListener('submit', function (event) {
            event.preventDefault();

            if (isReadOnly()) {
                return;
            }

            var token = document.querySelector('meta[name="csrf-token"]');
            var submit = form.querySelector('[type="submit"]');
            submit.disabled = true;
            showDialogError('');

            fetch((window.estimateAppBase || '') + '/parties/quick', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token ? token.getAttribute('content') : ''
                },
                body: JSON.stringify({
                    business_name: nameInput.value,
                    business_shortname: shortInput.value,
                    current_address: addressInput.value
                })
            }).then(function (response) {
                return response.json().then(function (body) {
                    return { ok: response.ok, body: body };
                });
            }).then(function (result) {
                if (!result.ok) {
                    var errors = result.body && result.body.errors ? result.body.errors : {};
                    var first = Object.keys(errors).map(function (key) {
                        return errors[key] && errors[key][0];
                    }).filter(Boolean)[0];
                    showDialogError(first || (result.body && result.body.message) || 'Could not add the organisation.');
                    return;
                }

                var party = {
                    id: result.body.id,
                    name: result.body.name,
                    address: result.body.address || ''
                };
                parties.push(party);
                window.estimateParties = parties;
                closeDialog();
                chooseParty(party);
            }).catch(function () {
                showDialogError('Could not add the organisation.');
            }).finally(function () {
                submit.disabled = false;
            });
        });
    }

    function bindPrintTitle() {
        window.addEventListener('beforeprint', function () {
            updateDocumentTitle();
        });
    }

    function setLockedUI(locked) {
        isLocked = !!locked;
        document.body.classList.toggle('estimate-locked', isLocked);
        document.body.classList.toggle('estimate-spectator', isSpectator);

        var readOnly = isReadOnly();

        document.querySelectorAll('.txtfld:not(.itemAmtInput)').forEach(function (input) {
            input.readOnly = readOnly;
        });

        document.querySelectorAll('.estimateCalculatorField').forEach(function (input) {
            input.readOnly = false;
            input.disabled = false;
        });

        document.querySelectorAll('.categorySelect').forEach(function (select) {
            select.disabled = readOnly;
            syncCategoryCombo(select);
        });

        document.querySelectorAll('.rateToggleBtn').forEach(function (button) {
            button.disabled = readOnly;
        });

        document.querySelectorAll('.orgPickerAdd').forEach(function (button) {
            button.disabled = readOnly;
        });

        if (readOnly) {
            document.querySelectorAll('.orgPickerList').forEach(function (list) {
                list.hidden = true;
            });
        }

        document.querySelectorAll('.estimateStartEditBtn').forEach(function (button) {
            button.disabled = isLocked;
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.addEventListener('input', function (event) {
            if (event.target.matches('.txtfld') && !event.target.matches('.companyNameInput')) {
                uppercaseInput(event.target);
            }

            if (event.target.matches('.itemNameInput, .itemDescriptionInput')) {
                resizeItemNameField(event.target);
            }

            if (event.target.matches('.companyNameInput')) {
                updateDocumentTitle();
            }

            if (event.target.matches('.projectTypeInput, .projectOwnerInput, .eventDateInput, .organisationAddressInput, .quotationDateInput')) {
                var tableEl = document.querySelector('.frmTable table');

                if (tableEl) {
                    scheduleSave(tableEl);
                }
            }
        }, true);

        bindPrintTitle();
        updateDocumentTitle();
        updateCreateVendorButton();

        if (appConfig.enablePrint !== false) {
            var printBtn = document.querySelector('.estimatePrintBtn');

            if (printBtn) {
                printBtn.addEventListener('click', function () {
                    updateDocumentTitle();
                    resizeAllItemNameFields(document);
                    window.print();
                });
            }
        }

        var table = document.querySelector('.frmTable table');

        if (!table) {
            return;
        }

        if (appConfig.enableRateToggle !== false) {
            document.querySelectorAll('.rateToggleBtn').forEach(function (button) {
                button.addEventListener('click', function () {
                    if (isReadOnly()) {
                        return;
                    }

                    setRateMode(button.getAttribute('data-rate-mode'), table);
                });
            });

            updateRateToggleUI();
        }

        applyState(estimateData, table);
        resizeAllItemNameFields(table);
        enhanceCategorySelects(table);

        if (window.MutationObserver) {
            new MutationObserver(function () {
                enhanceCategorySelects(table);
            }).observe(table, { childList: true, subtree: true });
        }

        setLockedUI(isLocked);
        bindOrganisationPicker();
        bindProfitCalculator(table);

        table.addEventListener('keydown', function (event) {
            if (event.key !== 'Enter' || event.shiftKey || event.ctrlKey || event.altKey || event.metaKey || event.isComposing) {
                return;
            }

            var field = event.target;

            if (isReadOnly() || !field.matches || !field.matches('tr.item-row .txtfld') || field.readOnly) {
                return;
            }

            event.preventDefault();
            closeAllSuggestLists();
            addRowAfter(field.closest('tr.item-row'), table);
        });

        table.addEventListener('change', function (event) {
            if (isReadOnly()) {
                return;
            }

            if (event.target.matches('.categorySelect')) {
                updateFooterTotals(table);
            }
        });

        table.addEventListener('input', function (event) {
            if (isReadOnly()) {
                return;
            }

            if (event.target.matches('.discountInput')) {
                updateFooterTotals(table);
                return;
            }

            if (event.target.matches('.itemNameInput')) {
                handleItemNameInput(event.target);
            }

            var row = event.target.closest('tr.item-row');

            if (row && event.target.matches('.itemSqftInput, .itemQtyInput, .itemDayInput, .itemRateInput')) {
                recalculateFromRow(row, table);
                return;
            }

            if (row && event.target.matches('.txtfld')) {
                updateFooterTotals(table);
            }
        });

        table.addEventListener('focusout', function (event) {
            if (isReadOnly()) {
                return;
            }

            if (!event.target.matches('.discountInput')) {
                return;
            }

            if (parseAmount(event.target.value) === 0) {
                discountEditing = false;
                updateFooterTotals(table);
            }
        });

        table.addEventListener('focusin', function (event) {
            if (isReadOnly()) {
                return;
            }

            if (event.target.matches('.discountInput')) {
                discountEditing = true;
                updateDiscountRowVisibility(table, parseAmount(event.target.value));
                return;
            }

            if (event.target.matches('.itemNameInput') && event.target.value.trim() !== '') {
                activeSuggestInput = event.target;
                fetchItemSuggestions(event.target);
            }
        });

        table.addEventListener('mousedown', function (event) {
            if (isReadOnly()) {
                return;
            }

            var option = event.target.closest('.itemSuggestOption');

            if (!option) {
                return;
            }

            event.preventDefault();

            var wrap = option.closest('.itemNameWrap');
            var row = option.closest('tr.item-row');
            var input = wrap ? wrap.querySelector('.itemNameInput') : null;
            var listEl = wrap ? wrap.querySelector('.itemSuggestList') : null;

            if (row && option._itemData) {
                applyItemSelection(row, option._itemData, table);
            }

            if (listEl) {
                listEl.classList.remove('is-open');
                listEl.innerHTML = '';
            }

            if (input) {
                input.focus();
            }

            activeSuggestInput = null;
        });

        document.addEventListener('click', function (event) {
            if (!event.target.closest('.itemNameWrap')) {
                closeAllSuggestLists();
            }
        });

        table.addEventListener('click', function (event) {
            if (isReadOnly()) {
                return;
            }

            var addDayBtn = event.target.closest('.addDayBtn');

            if (addDayBtn) {
                setDayColumn(table, true);
                var firstDay = table.querySelector('.itemDayInput');

                if (firstDay) {
                    firstDay.focus();
                }

                return;
            }

            var removeDayBtn = event.target.closest('.removeDayBtn');

            if (removeDayBtn) {
                var hasDayValue = false;

                table.querySelectorAll('.itemDayInput').forEach(function (input) {
                    if (String(input.value || '').trim() !== '') {
                        hasDayValue = true;
                    }
                });

                if (hasDayValue && !window.confirm('Remove the Day column? Line totals will no longer be multiplied by day.')) {
                    return;
                }

                setDayColumn(table, false);
                return;
            }

            var addDiscountBtn = event.target.closest('.addDiscountBtn');

            if (addDiscountBtn) {
                showDiscountRow(table);
                return;
            }

            var addGroupBtn = event.target.closest('.addGrpBtn');

            if (addGroupBtn) {
                addGroup(table);
                return;
            }

            var addRowBtn = event.target.closest('.addRowBtn');

            if (addRowBtn) {
                var groupForRow = addRowBtn.closest('tbody.estimate-group');
                addRow(groupForRow, table);
                return;
            }

            var closeRowBtn = event.target.closest('.closeBtn');

            if (closeRowBtn) {
                removeRow(closeRowBtn.closest('tr.item-row'), table);
                return;
            }

            var closeGroupBtn = event.target.closest('.closeBtnGroup');

            if (closeGroupBtn) {
                removeGroup(closeGroupBtn.closest('tbody.estimate-group'), table);
            }
        });

        updateFooterTotals(table, false);
        initGroupDragDrop(table);
        tryRestoreEditSession(table);

        if (saveEnabled && !isSpectator && estimateId && editToken) {
            storeEditToken(estimateId, editToken);
            startEditHeartbeat(table);
        }

        var startEditBtn = document.querySelector('.estimateStartEditBtn');

        if (startEditBtn) {
            startEditBtn.addEventListener('click', function () {
                startEditingEstimate(table);
            });
        }

        var createVendorBtn = document.querySelector('.estimateCreateVendorBtn');

        if (createVendorBtn) {
            createVendorBtn.addEventListener('click', function () {
                submitVendorRequirement(table);
            });
        }

        var exportVendorBtn = document.querySelector('.estimateExportVendorBtn');

        if (exportVendorBtn) {
            exportVendorBtn.addEventListener('click', function () {
                exportVendorRequirement(table);
            });
        }

        if (!saveEnabled) {
            setSaveStatus('hidden');
        }

        window.addEventListener('beforeunload', function () {
            if (saveTimer) {
                clearTimeout(saveTimer);
                saveTimer = null;
            }

            releaseEditLock();
        });
    });
})();
