(function () {
    var cfg = window.estimateListConfig || {};
    var currentTab = cfg.tab || 'open';
    var acceptedFilterBar = document.querySelector('.acceptedFilterBar');
    var acceptedFilterEmpty = document.querySelector('.acceptedFilterEmpty');
    var acceptedAmountTotalEl = document.querySelector('.acceptedAmountTotal');
    var acceptedCustomRange = document.querySelector('.acceptedCustomRange');
    var acceptedDateFrom = document.querySelector('.acceptedDateFrom');
    var acceptedDateTo = document.querySelector('.acceptedDateTo');
    var acceptedRange = 'all';
    var partyFilter = document.querySelector('.partyFilter');
    var partyInput = partyFilter ? partyFilter.querySelector('.partyFilterInput') : null;
    var partyList = partyFilter ? partyFilter.querySelector('.partyFilterList') : null;
    var partyClear = partyFilter ? partyFilter.querySelector('.partyFilterClear') : null;
    var partyEmpty = document.querySelector('.partyFilterEmpty');
    var partyExact = false;
    var partyActiveIndex = -1;
    var partyNames = partyChoices();

    function headers() {
        return {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': cfg.csrf || '',
            'X-Requested-With': 'XMLHttpRequest'
        };
    }

    function pad2(value) {
        return value < 10 ? '0' + value : String(value);
    }

    function formatYmd(date) {
        return date.getFullYear() + '-' + pad2(date.getMonth() + 1) + '-' + pad2(date.getDate());
    }

    function parseYmd(value) {
        var parts = String(value || '').split('-');
        if (parts.length !== 3) {
            return null;
        }

        var year = parseInt(parts[0], 10);
        var month = parseInt(parts[1], 10);
        var day = parseInt(parts[2], 10);
        if (!year || !month || !day) {
            return null;
        }

        return new Date(year, month - 1, day);
    }

    function formatAmount(value) {
        var rounded = Math.round(Number(value) || 0);
        var sign = rounded < 0 ? '-' : '';
        var digits = String(Math.abs(rounded));
        return sign + digits.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    }

    function monthBounds(offset) {
        var todayAttr = acceptedFilterBar ? acceptedFilterBar.getAttribute('data-today') : '';
        var today = parseYmd(todayAttr) || new Date();
        var start = new Date(today.getFullYear(), today.getMonth() + offset, 1);
        var end = new Date(today.getFullYear(), today.getMonth() + offset + 1, 0);
        return { from: formatYmd(start), to: formatYmd(end) };
    }

    function currentAcceptedRange() {
        if (acceptedRange === 'this_month') {
            return monthBounds(0);
        }

        if (acceptedRange === 'previous_month') {
            return monthBounds(-1);
        }

        if (acceptedRange === 'custom') {
            var from = acceptedDateFrom && acceptedDateFrom.value ? acceptedDateFrom.value : '';
            var to = acceptedDateTo && acceptedDateTo.value ? acceptedDateTo.value : '';
            if (from && to && from > to) {
                return { from: to, to: from };
            }
            return { from: from, to: to };
        }

        return { from: '', to: '' };
    }

    function partyChoices() {
        var names = Array.isArray(cfg.parties) ? cfg.parties.slice() : [];
        var seen = {};

        names.forEach(function (name) {
            seen[String(name).trim().toLowerCase()] = true;
        });

        document.querySelectorAll('.quotationRow').forEach(function (row) {
            var name = (row.getAttribute('data-company') || '').trim();
            var key = name.toLowerCase();
            if (name && !seen[key]) {
                seen[key] = true;
                names.push(name);
            }
        });

        names.sort(function (left, right) {
            return left.localeCompare(right);
        });

        return names;
    }

    function partyQuery() {
        return partyInput ? partyInput.value.trim().toLowerCase() : '';
    }

    function rowMatchesParty(row) {
        var query = partyQuery();
        if (!query) {
            return true;
        }

        var company = (row.getAttribute('data-company') || '').trim().toLowerCase();
        if (partyExact) {
            return company === query;
        }

        return company.indexOf(query) !== -1;
    }

    function applyQuotationFilters() {
        var range = acceptedFilterBar ? currentAcceptedRange() : { from: '', to: '' };
        var rows = document.querySelectorAll('.quotationRow');
        var visibleCount = 0;
        var total = 0;
        var query = partyQuery();

        rows.forEach(function (row) {
            var date = row.getAttribute('data-event-date') || '';
            var inRange = true;

            if (range.from && (!date || date < range.from)) {
                inRange = false;
            }

            if (range.to && (!date || date > range.to)) {
                inRange = false;
            }

            var visible = inRange && rowMatchesParty(row);
            row.hidden = !visible;
            if (visible) {
                visibleCount += 1;
                total += parseFloat(row.getAttribute('data-grand-total')) || 0;
            }
        });

        if (acceptedAmountTotalEl) {
            acceptedAmountTotalEl.textContent = formatAmount(total);
        }

        if (acceptedFilterEmpty) {
            acceptedFilterEmpty.hidden = query !== '' || visibleCount > 0 || rows.length === 0;
        }

        if (partyEmpty) {
            partyEmpty.hidden = query === '' || visibleCount > 0 || rows.length === 0;
        }

        var wrap = document.querySelector('.estimatesTableWrap') || document.querySelector('.tableWrap');
        if (wrap && rows.length) {
            wrap.hidden = visibleCount === 0;
        }

        if (partyClear) {
            partyClear.hidden = query === '';
        }
    }

    function closePartyList() {
        if (!partyList || !partyInput) {
            return;
        }

        partyList.hidden = true;
        partyList.innerHTML = '';
        partyInput.setAttribute('aria-expanded', 'false');
        partyActiveIndex = -1;
    }

    function renderPartyList() {
        if (!partyList || !partyInput) {
            return;
        }

        var query = partyQuery();
        var matches = partyNames.filter(function (name) {
            return query === '' || name.toLowerCase().indexOf(query) !== -1;
        }).slice(0, 30);

        partyList.innerHTML = '';
        partyActiveIndex = -1;

        if (!matches.length) {
            closePartyList();
            return;
        }

        matches.forEach(function (name) {
            var button = document.createElement('button');
            button.type = 'button';
            button.className = 'partyFilterOption';
            button.textContent = name;
            button.addEventListener('mousedown', function (event) {
                event.preventDefault();
                chooseParty(name);
            });
            partyList.appendChild(button);
        });

        partyList.hidden = false;
        partyInput.setAttribute('aria-expanded', 'true');
    }

    function chooseParty(name) {
        if (!partyInput) {
            return;
        }

        partyInput.value = name;
        partyExact = true;
        closePartyList();
        applyQuotationFilters();
    }

    function movePartyOption(step) {
        var options = partyList ? partyList.querySelectorAll('.partyFilterOption') : [];
        if (!options.length) {
            return;
        }

        partyActiveIndex = (partyActiveIndex + step + options.length) % options.length;
        options.forEach(function (option, index) {
            option.classList.toggle('is-active', index === partyActiveIndex);
        });
        options[partyActiveIndex].scrollIntoView({ block: 'nearest' });
    }

    if (acceptedFilterBar) {
        acceptedFilterBar.querySelectorAll('.acceptedFilterPill').forEach(function (button) {
            button.addEventListener('click', function () {
                var range = button.getAttribute('data-range');
                if (!range || range === acceptedRange) {
                    return;
                }

                acceptedRange = range;
                acceptedFilterBar.querySelectorAll('.acceptedFilterPill').forEach(function (item) {
                    var isActive = item === button;
                    item.classList.toggle('is-active', isActive);
                    item.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                });

                if (acceptedCustomRange) {
                    acceptedCustomRange.hidden = range !== 'custom';
                }

                applyQuotationFilters();
            });
        });

        if (acceptedDateFrom) {
            acceptedDateFrom.addEventListener('change', applyQuotationFilters);
        }

        if (acceptedDateTo) {
            acceptedDateTo.addEventListener('change', applyQuotationFilters);
        }
    }

    if (partyInput) {
        partyInput.addEventListener('focus', renderPartyList);
        partyInput.addEventListener('input', function () {
            partyExact = false;
            renderPartyList();
            applyQuotationFilters();
        });
        partyInput.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                if (partyList && partyList.hidden) {
                    renderPartyList();
                }
                movePartyOption(1);
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                movePartyOption(-1);
            } else if (event.key === 'Enter') {
                var active = partyList ? partyList.querySelector('.partyFilterOption.is-active') : null;
                if (active) {
                    event.preventDefault();
                    chooseParty(active.textContent);
                }
            } else if (event.key === 'Escape') {
                closePartyList();
            }
        });
        partyInput.addEventListener('blur', function () {
            window.setTimeout(closePartyList, 150);
        });
    }

    if (partyClear) {
        partyClear.addEventListener('click', function () {
            if (partyInput) {
                partyInput.value = '';
            }
            partyExact = false;
            closePartyList();
            applyQuotationFilters();
            if (partyInput) {
                partyInput.focus();
            }
        });
    }

    document.addEventListener('click', function (event) {
        if (partyFilter && !partyFilter.contains(event.target)) {
            closePartyList();
        }
    });

    function updateTabCount(tab, delta) {
        var countEl = document.querySelector('.estimatesTabCount[data-tab-count="' + tab + '"]');
        if (!countEl) {
            return;
        }

        var count = parseInt(countEl.textContent, 10) || 0;
        countEl.textContent = Math.max(0, count + delta);
    }

    function showTabEmptyMessage() {
        var table = document.querySelector('.estimatesTable');
        if (table && table.querySelector('tbody tr')) {
            applyQuotationFilters();
            return;
        }

        var wrap = document.querySelector('.estimatesTableWrap');
        if (wrap) {
            wrap.remove();
        }

        if (acceptedFilterBar) {
            acceptedFilterBar.remove();
            acceptedFilterBar = null;
        }

        if (acceptedFilterEmpty) {
            acceptedFilterEmpty.remove();
            acceptedFilterEmpty = null;
        }

        if (partyFilter) {
            partyFilter.remove();
            partyFilter = null;
        }

        if (partyEmpty) {
            partyEmpty.remove();
            partyEmpty = null;
        }

        if (document.querySelector('.estimatesTabEmptyMessage')) {
            return;
        }

        var labels = { open: 'open', accepted: 'accepted', rejected: 'rejected' };
        var message = document.createElement('p');
        message.className = 'empty estimatesTabEmptyMessage';
        message.textContent = 'No ' + (labels[currentTab] || 'open') + ' quotations.';
        var tabs = document.querySelector('.tabs');
        if (tabs && tabs.parentNode) {
            tabs.parentNode.insertBefore(message, tabs.nextSibling);
        }
    }

    function copyText(text) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            return navigator.clipboard.writeText(text);
        }

        return new Promise(function (resolve, reject) {
            var input = document.createElement('textarea');
            input.value = text;
            input.setAttribute('readonly', '');
            input.style.position = 'fixed';
            input.style.opacity = '0';
            document.body.appendChild(input);
            input.select();

            try {
                document.execCommand('copy') ? resolve() : reject();
            } catch (err) {
                reject(err);
            } finally {
                document.body.removeChild(input);
            }
        });
    }

    function bindListFieldSave(input, saveRequest) {
        var lastSaved = input.value;

        function saveField() {
            var id = input.getAttribute('data-id');
            var value = input.value.trim();

            if (value === lastSaved) {
                return;
            }

            input.classList.remove('is-saved', 'is-error');
            input.classList.add('is-saving');

            saveRequest(id, value).then(function (response) {
                return response.json().then(function (data) {
                    if (!response.ok) {
                        throw new Error(data.error || 'Save failed');
                    }
                    return data;
                });
            }).then(function () {
                lastSaved = value;
                input.value = value;
                input.classList.remove('is-saving');
                input.classList.add('is-saved');
                window.setTimeout(function () {
                    input.classList.remove('is-saved');
                }, 1500);
            }).catch(function () {
                input.classList.remove('is-saving');
                input.classList.add('is-error');
                input.value = lastSaved;
                window.setTimeout(function () {
                    input.classList.remove('is-error');
                }, 2000);
            });
        }

        input.addEventListener('blur', saveField);
        input.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                input.blur();
            }
        });
    }

    document.querySelectorAll('.estimateCopyUrlBtn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var url = btn.getAttribute('data-url');
            if (!url) {
                return;
            }

            copyText(url).then(function () {
                btn.classList.add('is-copied');
                window.setTimeout(function () {
                    btn.classList.remove('is-copied');
                }, 2000);
            }).catch(function () {
                window.prompt('Copy this URL:', url);
            });
        });
    });

    document.querySelectorAll('.estimateListPhoneInput').forEach(function (input) {
        bindListFieldSave(input, function (id, value) {
            return fetch(cfg.phoneUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: headers(),
                body: JSON.stringify({ id: id, phone: value })
            });
        });
    });

    document.querySelectorAll('.estimateListProjectOwnerInput').forEach(function (input) {
        bindListFieldSave(input, function (id, value) {
            return fetch(cfg.fieldsUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: headers(),
                body: JSON.stringify({
                    id: id,
                    field: input.getAttribute('data-field'),
                    value: value
                })
            });
        });
    });

    document.querySelectorAll('.estimateWorkflowToggle').forEach(function (group) {
        group.addEventListener('click', function (event) {
            var pill = event.target.closest('.estimateWorkflowPill');
            if (!pill || !group.contains(pill) || pill.classList.contains('is-active') || group.classList.contains('is-saving')) {
                return;
            }

            var id = group.getAttribute('data-id');
            var status = pill.getAttribute('data-status');
            if (!id || !status) {
                return;
            }

            var previous = group.querySelector('.estimateWorkflowPill.is-active');
            group.classList.add('is-saving');
            group.classList.remove('is-error');

            fetch(cfg.statusUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: headers(),
                body: JSON.stringify({ id: id, status: status })
            }).then(function (response) {
                return response.json().then(function (data) {
                    if (!response.ok) {
                        throw new Error(data.error || 'Save failed');
                    }
                    return data;
                });
            }).then(function (data) {
                group.querySelectorAll('.estimateWorkflowPill').forEach(function (item) {
                    var isActive = item === pill;
                    item.classList.toggle('is-active', isActive);
                    item.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                });
                group.classList.remove('is-saving');

                if (data.status && data.status !== currentTab) {
                    var row = group.closest('tr');
                    if (row) {
                        row.remove();
                        updateTabCount(currentTab, -1);
                        updateTabCount(data.status, 1);
                        showTabEmptyMessage();
                    }
                }
            }).catch(function () {
                group.classList.remove('is-saving');
                group.classList.add('is-error');
                if (previous) {
                    group.querySelectorAll('.estimateWorkflowPill').forEach(function (item) {
                        var isActive = item === previous;
                        item.classList.toggle('is-active', isActive);
                        item.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                    });
                }
                window.setTimeout(function () {
                    group.classList.remove('is-error');
                }, 2000);
            });
        });
    });

    function closeRowMenus(except) {
        document.querySelectorAll('.rowMenu.is-open').forEach(function (menu) {
            if (menu === except) {
                return;
            }

            menu.classList.remove('is-open');
            var list = menu.querySelector('.rowMenuList');
            var button = menu.querySelector('.rowMenuBtn');

            if (list) {
                list.hidden = true;
            }

            if (button) {
                button.setAttribute('aria-expanded', 'false');
            }
        });
    }

    function placeRowMenu(menu) {
        var button = menu.querySelector('.rowMenuBtn');
        var list = menu.querySelector('.rowMenuList');

        if (!button || !list) {
            return;
        }

        var rect = button.getBoundingClientRect();
        list.style.top = (rect.bottom + 4) + 'px';
        list.style.right = Math.max(8, window.innerWidth - rect.right) + 'px';
        list.style.left = 'auto';
    }

    document.addEventListener('click', function (event) {
        var button = event.target.closest('.rowMenuBtn');

        if (button) {
            var menu = button.closest('.rowMenu');
            var list = menu ? menu.querySelector('.rowMenuList') : null;

            if (!menu || !list) {
                return;
            }

            var willOpen = list.hidden;
            closeRowMenus(willOpen ? menu : null);
            list.hidden = !willOpen;
            menu.classList.toggle('is-open', willOpen);
            button.setAttribute('aria-expanded', willOpen ? 'true' : 'false');

            if (willOpen) {
                placeRowMenu(menu);
            }

            return;
        }

        if (!event.target.closest('.rowMenuList')) {
            closeRowMenus(null);
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeRowMenus(null);
        }
    });

    window.addEventListener('scroll', function () {
        closeRowMenus(null);
    }, true);

    window.addEventListener('resize', function () {
        closeRowMenus(null);
    });
})();
