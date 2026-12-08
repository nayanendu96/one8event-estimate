(function () {
    var form = document.getElementById('planningForm');

    if (!form) {
        return;
    }

    var tabInput = form.querySelector('[name="return_tab"]');

    function active(value) {
        var text = String(value == null ? '' : value).trim();

        return text !== '' && text !== '~';
    }

    function parseAmount(value) {
        var number = parseFloat(String(value == null ? '' : value).replace(/,/g, ''));

        return isFinite(number) ? number : 0;
    }

    function roundMoney(number) {
        return Math.round(number * 100) / 100;
    }

    function formatMoney(number) {
        var sign = number < 0 ? '-' : '';
        var fixed = Math.abs(roundMoney(number)).toFixed(2);
        var parts = fixed.split('.');
        parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');

        return sign + parts.join('.');
    }

    function lineAmount(unit, qty, rate) {
        if (!active(rate)) {
            return 0;
        }

        var sqft = active(unit) ? parseAmount(unit) : 1;
        var quantity = active(qty) ? parseAmount(qty) : 1;

        return sqft * quantity * parseAmount(rate);
    }

    function recalcLine(row) {
        var rate = row.querySelector('.lineRate');
        var gst = row.querySelector('.lineGst');

        if (!rate || !gst) {
            return;
        }

        var amount = roundMoney(lineAmount(row.getAttribute('data-unit'), row.getAttribute('data-qty'), rate.value));
        var gstAmount = roundMoney(amount * parseAmount(gst.value) / 100);
        row.querySelector('.lineAmount').textContent = formatMoney(amount);
        row.querySelector('.lineGstAmount').textContent = formatMoney(gstAmount);
        row.querySelector('.lineGross').textContent = formatMoney(roundMoney(amount + gstAmount));
    }

    function bindLine(row) {
        var vendor = row.querySelector('.lineVendor');
        var rate = row.querySelector('.lineRate');
        var gst = row.querySelector('.lineGst');

        if (!vendor || !rate || !gst) {
            return;
        }

        vendor.addEventListener('change', function () {
            var option = vendor.options[vendor.selectedIndex];
            gst.value = vendor.value ? (option && option.dataset.gst ? option.dataset.gst : '0') : '0';
            recalcLine(row);
            refreshVendorSpend();
        });
        rate.addEventListener('input', function () {
            recalcLine(row);
            refreshVendorSpend();
        });
        gst.addEventListener('input', function () {
            recalcLine(row);
            refreshVendorSpend();
        });
        recalcLine(row);
    }

    function bindManpower(row) {
        var user = row.querySelector('.manpowerUser');
        var role = row.querySelector('.manpowerRole');
        var days = row.querySelector('.manpowerDays');
        var rate = row.querySelector('.manpowerRate');

        function syncRole() {
            var option = user.options[user.selectedIndex];
            var labour = !!(option && option.dataset.labour === '1');
            var driver = !!(option && option.dataset.driver === '1');
            var labourOption = role.querySelector('[value="labour"]');
            var driverOption = role.querySelector('[value="driver"]');

            if (labourOption) {
                labourOption.disabled = user.value !== '' && !labour;
            }

            if (driverOption) {
                driverOption.disabled = user.value !== '' && !driver;
            }

            if (role.selectedOptions[0] && role.selectedOptions[0].disabled) {
                role.value = labour ? 'labour' : (driver ? 'driver' : 'labour');
            }
        }

        function syncWage() {
            var dayValue = days.value.trim();
            var rateValue = rate.value.trim();
            var amount = 0;

            if (dayValue !== '' && rateValue !== '') {
                amount = roundMoney(parseAmount(dayValue) * parseAmount(rateValue));
            }

            row.querySelector('.manpowerAmount').textContent = formatMoney(amount);
        }

        user.addEventListener('change', syncRole);
        days.addEventListener('input', syncWage);
        rate.addEventListener('input', syncWage);
        syncRole();
        syncWage();
    }

    function refreshVendorSpend() {
        var body = document.getElementById('vendorSpendBody');
        var totals = document.getElementById('itemTotals');

        if (!body || !totals) {
            return;
        }

        var vendors = {};
        var amount = 0;
        var gst = 0;
        var gross = 0;

        form.querySelectorAll('.planningLine:not(.lineRemoved)').forEach(function (line) {
            var amountCell = line.querySelector('.lineAmount');
            var gstCell = line.querySelector('.lineGstAmount');
            var grossCell = line.querySelector('.lineGross');

            if (!amountCell || !gstCell || !grossCell) {
                return;
            }

            var lineAmountValue = parseAmount(amountCell.textContent);
            var lineGstValue = parseAmount(gstCell.textContent);
            var lineGrossValue = parseAmount(grossCell.textContent);
            var select = line.querySelector('.lineVendor');
            var key = select && select.value ? select.value : 'none';
            var name = 'Not assigned';

            if (select && select.value && select.selectedOptions[0]) {
                name = select.selectedOptions[0].textContent.trim();
            }

            if (!vendors[key]) {
                vendors[key] = { name: name, amount: 0, gst: 0, gross: 0, assigned: key !== 'none' };
            }

            vendors[key].amount = roundMoney(vendors[key].amount + lineAmountValue);
            vendors[key].gst = roundMoney(vendors[key].gst + lineGstValue);
            vendors[key].gross = roundMoney(vendors[key].gross + lineGrossValue);
            amount = roundMoney(amount + lineAmountValue);
            gst = roundMoney(gst + lineGstValue);
            gross = roundMoney(gross + lineGrossValue);
        });

        var rows = Object.keys(vendors).map(function (key) {
            return vendors[key];
        }).sort(function (a, b) {
            if (a.assigned !== b.assigned) {
                return a.assigned ? -1 : 1;
            }

            return a.name.localeCompare(b.name);
        });

        body.innerHTML = '';

        if (rows.length === 0) {
            var empty = document.createElement('tr');
            empty.innerHTML = '<td colspan="4">No items to plan.</td>';
            body.appendChild(empty);
        }

        rows.forEach(function (row) {
            var tr = document.createElement('tr');
            tr.innerHTML = '<td></td><td class="num"></td><td class="num"></td><td class="num"></td>';
            tr.children[0].textContent = row.name;
            tr.children[1].textContent = formatMoney(row.amount);
            tr.children[2].textContent = formatMoney(row.gst);
            tr.children[3].textContent = formatMoney(row.gross);
            body.appendChild(tr);
        });

        totals.querySelector('[data-total="amount"]').textContent = formatMoney(amount);
        totals.querySelector('[data-total="gst"]').textContent = formatMoney(gst);
        totals.querySelector('[data-total="gross"]').textContent = formatMoney(gross);
    }

    function nameFields(row, group, index) {
        row.querySelectorAll('[data-name]').forEach(function (field) {
            field.name = group + '[' + index + '][' + field.getAttribute('data-name') + ']';
        });
    }

    function showTab(name) {
        form.querySelectorAll('[data-planning-tab]').forEach(function (button) {
            var on = button.getAttribute('data-planning-tab') === name;
            button.classList.toggle('is-active', on);
            button.setAttribute('aria-selected', on ? 'true' : 'false');
        });
        form.querySelectorAll('[data-planning-panel]').forEach(function (panel) {
            panel.hidden = panel.getAttribute('data-planning-panel') !== name;
        });
        tabInput.value = name;
    }

    var manpowerSeq = form.querySelectorAll('#manpowerBody .manpowerRow').length;

    form.querySelectorAll('.planningLine').forEach(bindLine);
    form.querySelectorAll('#manpowerBody .manpowerRow').forEach(bindManpower);

    form.querySelectorAll('.categoryVendor').forEach(function (select) {
        select.addEventListener('change', function () {
            if (!select.value) {
                return;
            }

            var group = select.closest('[data-category]');
            group.querySelectorAll('.lineVendor').forEach(function (line) {
                line.value = select.value;
                line.dispatchEvent(new Event('change'));
            });
            select.value = '';
        });
    });

    form.querySelectorAll('[data-planning-tab]').forEach(function (button) {
        button.addEventListener('click', function () {
            showTab(button.getAttribute('data-planning-tab'));
        });
    });

    document.getElementById('addManpower').addEventListener('click', function () {
        var row = document.getElementById('manpowerTemplate').content.firstElementChild.cloneNode(true);
        nameFields(row, 'manpower', manpowerSeq);
        manpowerSeq += 1;
        document.getElementById('manpowerBody').appendChild(row);
        bindManpower(row);
    });

    form.addEventListener('click', function (event) {
        var button = event.target.closest('[data-remove-row]');

        if (!button || !form.contains(button)) {
            return;
        }

        var row = button.closest('tr');

        if (row) {
            row.remove();
        }

        refreshVendorSpend();
    });

    refreshVendorSpend();
    showTab(tabInput.value || 'items');
})();
