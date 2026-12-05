(function () {
    'use strict';

    document.querySelectorAll('[data-directory]').forEach(function (toolbar) {
        var root = toolbar.closest('.card') || document;
        var search = toolbar.querySelector('[data-dir-search]');
        var select = toolbar.querySelector('[data-dir-select]');
        var count = toolbar.querySelector('[data-dir-count]');
        var pills = toolbar.querySelectorAll('[data-dir-segment]');
        var rows = root.querySelectorAll('tr.dirRow');
        var wrap = root.querySelector('[data-dir-table]');
        var empty = root.querySelector('[data-dir-empty]');
        var one = toolbar.getAttribute('data-noun-one') || 'record';
        var many = toolbar.getAttribute('data-noun-many') || 'records';
        var segment = 'all';

        function apply() {
            if (rows.length === 0) {
                return;
            }

            var query = search ? search.value.trim().toLowerCase() : '';
            var choice = select ? select.value : '';
            var shown = 0;

            rows.forEach(function (row) {
                var text = (row.getAttribute('data-search') || '').toLowerCase();
                var segments = (row.getAttribute('data-segments') || '').split(' ');
                var rowChoice = row.getAttribute('data-select') || '';
                var visible = (query === '' || text.indexOf(query) !== -1)
                    && (segment === 'all' || segments.indexOf(segment) !== -1)
                    && (choice === '' || rowChoice === choice);

                row.hidden = !visible;

                if (visible) {
                    shown += 1;
                }
            });

            if (count) {
                count.textContent = shown + ' ' + (shown === 1 ? one : many);
            }

            if (wrap) {
                wrap.hidden = shown === 0;
            }

            if (empty) {
                empty.hidden = shown !== 0;
            }
        }

        if (search) {
            search.addEventListener('input', apply);
        }

        if (select) {
            select.addEventListener('change', apply);
        }

        pills.forEach(function (pill) {
            pill.addEventListener('click', function () {
                segment = pill.getAttribute('data-dir-segment');
                pills.forEach(function (other) {
                    other.classList.toggle('is-active', other === pill);
                });
                apply();
            });
        });

        rows.forEach(function (row) {
            row.addEventListener('click', function (event) {
                var href = row.getAttribute('data-href');

                if (!href || event.target.closest('a, button, input, select, textarea, label, form, .rowMenu')) {
                    return;
                }

                window.location = href;
            });
        });

        apply();
    });
})();
