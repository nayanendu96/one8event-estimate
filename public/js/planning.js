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
            refreshAdvanceRemains();
        });
        rate.addEventListener('input', function () {
            recalcLine(row);
            refreshAdvanceRemains();
        });
        gst.addEventListener('input', function () {
            recalcLine(row);
            refreshAdvanceRemains();
        });
        recalcLine(row);
    }

    function roster() {
        var people = [];
        var seen = {};

        form.querySelectorAll('#manpowerBody .manpowerRow').forEach(function (row) {
            var select = row.querySelector('.manpowerUser');

            if (!select || !select.value || seen[select.value]) {
                return;
            }

            seen[select.value] = true;
            var option = select.options[select.selectedIndex];
            people.push({
                id: select.value,
                name: option ? option.textContent : select.value
            });
        });

        return people;
    }

    function refreshAdvancePeople() {
        var people = roster();
        var seen = {};

        people.forEach(function (person) {
            seen[person.id] = true;
        });

        form.querySelectorAll('.advanceUser').forEach(function (select) {
            var current = select.value;
            select.innerHTML = '';
            var blank = document.createElement('option');
            blank.value = '';
            blank.textContent = 'Select person';
            select.appendChild(blank);
            people.forEach(function (person) {
                var option = document.createElement('option');
                option.value = person.id;
                option.textContent = person.name;
                select.appendChild(option);
            });
            select.value = seen[current] ? current : '';
        });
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

        user.addEventListener('change', function () {
            syncRole();
            refreshAdvancePeople();
        });
        days.addEventListener('input', syncWage);
        rate.addEventListener('input', syncWage);
        syncRole();
        syncWage();
    }

    function vendorGrossMap() {
        var map = {};

        form.querySelectorAll('.planningLine:not(.lineRemoved)').forEach(function (line) {
            var vendor = line.querySelector('.lineVendor');
            var gross = line.querySelector('.lineGross');

            if (!vendor || !vendor.value || !gross) {
                return;
            }

            map[vendor.value] = roundMoney((map[vendor.value] || 0) + parseAmount(gross.textContent));
        });

        return map;
    }

    function vendorAdvanceMap() {
        var map = {};

        form.querySelectorAll('#advanceBody .advanceRow').forEach(function (row) {
            var party = row.querySelector('.advanceParty');
            var vendor = row.querySelector('.advanceVendor');
            var amount = row.querySelector('.advanceAmount');

            if (!party || party.value === 'user' || !vendor || !vendor.value || !amount) {
                return;
            }

            map[vendor.value] = roundMoney((map[vendor.value] || 0) + parseAmount(amount.value));
        });

        return map;
    }

    function remainingLabel(amount) {
        var value = roundMoney(amount);

        if (value < -0.004) {
            return formatMoney(Math.abs(value)) + ' overpaid';
        }

        return formatMoney(value);
    }

    function refreshAdvanceRemains() {
        var gross = vendorGrossMap();
        var paid = vendorAdvanceMap();

        form.querySelectorAll('#advanceBody .advanceRow').forEach(function (row) {
            var hint = row.querySelector('.advanceRemain');
            var party = row.querySelector('.advanceParty');
            var vendor = row.querySelector('.advanceVendor');

            if (!hint) {
                return;
            }

            if (!party || party.value === 'user' || !vendor || !vendor.value) {
                hint.hidden = true;
                hint.textContent = '';
                hint.classList.remove('is-overpaid');
                return;
            }

            var due = roundMoney((gross[vendor.value] || 0) - (paid[vendor.value] || 0));

            hint.hidden = false;
            hint.textContent = (gross[vendor.value] == null ? 'No job amount assigned · ' : '') + 'Remaining ' + remainingLabel(due);
            hint.classList.toggle('is-overpaid', due < -0.004);
        });
    }

    function bindAdvance(row) {
        var party = row.querySelector('.advanceParty');
        var vendor = row.querySelector('.advanceVendor');
        var amount = row.querySelector('.advanceAmount');

        function sync() {
            var isVendor = party.value !== 'user';
            row.querySelector('.advanceVendorWrap').hidden = !isVendor;
            row.querySelector('.advanceUserWrap').hidden = isVendor;
            row.querySelector('.advanceVendor').disabled = !isVendor;
            row.querySelector('.advanceUser').disabled = isVendor;
            refreshAdvanceRemains();
        }

        party.addEventListener('change', sync);
        vendor.addEventListener('change', refreshAdvanceRemains);
        amount.addEventListener('input', refreshAdvanceRemains);
        sync();
    }

    function todayInputValue() {
        var now = new Date();
        var month = String(now.getMonth() + 1).padStart(2, '0');
        var day = String(now.getDate()).padStart(2, '0');

        return now.getFullYear() + '-' + month + '-' + day;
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
    var advanceSeq = form.querySelectorAll('#advanceBody .advanceRow').length;

    form.querySelectorAll('.planningLine').forEach(bindLine);
    form.querySelectorAll('#manpowerBody .manpowerRow').forEach(bindManpower);
    form.querySelectorAll('#advanceBody .advanceRow').forEach(bindAdvance);
    refreshAdvancePeople();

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
        refreshAdvancePeople();
    });

    document.getElementById('addAdvance').addEventListener('click', function () {
        var body = document.getElementById('advanceBody');
        var row = document.getElementById('advanceTemplate').content.firstElementChild.cloneNode(true);
        var dateField = row.querySelector('[data-name="paid_on"]');

        nameFields(row, 'advances', advanceSeq);
        advanceSeq += 1;

        if (dateField && !dateField.value) {
            dateField.value = todayInputValue();
        }

        body.insertBefore(row, body.firstChild);
        bindAdvance(row);
        refreshAdvancePeople();
        refreshAdvanceRemains();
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

        refreshAdvancePeople();
        refreshAdvanceRemains();
    });

    refreshAdvanceRemains();
    showTab(tabInput.value || 'items');
})();
