(function () {
    'use strict';

    var body = document.body;
    var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';

    /* ---------- sidebar drawer (small screens) ---------- */

    var menuBtn = document.getElementById('menuBtn');
    var sideBackdrop = document.getElementById('sideBackdrop');

    if (menuBtn) {
        menuBtn.addEventListener('click', function () {
            body.classList.toggle('sideOpen');
        });
    }

    if (sideBackdrop) {
        sideBackdrop.addEventListener('click', function () {
            body.classList.remove('sideOpen');
        });
    }

    /* ---------- confirm prompts ---------- */

    document.addEventListener('click', function (event) {
        var trigger = event.target.closest('[data-confirm]');

        if (trigger && !window.confirm(trigger.getAttribute('data-confirm'))) {
            event.preventDefault();
            event.stopPropagation();
        }
    }, true);

    /* ---------- row action menus ---------- */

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

    /* ---------- slide-over panel ---------- */

    var panel = document.getElementById('panel');
    var backdrop = document.getElementById('panelBackdrop');
    var dirty = false;
    var openToken = 0;

    if (!panel || !backdrop) {
        return;
    }

    function escapeHtml(value) {
        return String(value).replace(/[&<>"']/g, function (char) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char];
        });
    }

    function showPanel() {
        panel.classList.add('is-open');
        backdrop.classList.add('is-open');
        panel.setAttribute('aria-hidden', 'false');
        body.classList.add('panelOpen');
    }

    function hidePanel() {
        panel.classList.remove('is-open');
        backdrop.classList.remove('is-open');
        panel.setAttribute('aria-hidden', 'true');
        body.classList.remove('panelOpen');
        dirty = false;
        openToken += 1;
    }

    function closePanel(force) {
        if (!panel.classList.contains('is-open')) {
            return;
        }

        if (!force && dirty && !window.confirm('You have unsaved changes. Close without saving?')) {
            return;
        }

        hidePanel();
    }

    function runScripts(container) {
        container.querySelectorAll('script').forEach(function (old) {
            var script = document.createElement('script');

            Array.prototype.forEach.call(old.attributes, function (attr) {
                script.setAttribute(attr.name, attr.value);
            });

            script.text = old.textContent;
            old.parentNode.replaceChild(script, old);
        });
    }

    function setContent(html) {
        panel.innerHTML = html;
        runScripts(panel);
        dirty = false;

        var first = panel.querySelector('.panelBody input:not([type="hidden"]):not([type="file"]), .panelBody select, .panelBody textarea');

        if (first) {
            window.setTimeout(function () {
                first.focus();
            }, 60);
        }
    }

    function openPanel(url) {
        var token = ++openToken;

        panel.innerHTML = '<div class="panelHead"><h2>Loading</h2>'
            + '<button type="button" class="panelClose" data-panel-close aria-label="Close"><i class="fa-solid fa-xmark"></i></button></div>'
            + '<div class="panelLoading">Loading...</div>';
        showPanel();

        fetch(url, {
            credentials: 'same-origin',
            headers: {
                'X-Panel': '1',
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'text/html'
            }
        }).then(function (response) {
            if (!response.ok) {
                throw new Error(response.status === 403 ? 'You do not have access to this.' : 'Could not load the form.');
            }

            return response.text();
        }).then(function (html) {
            if (token === openToken) {
                setContent(html);
            }
        }).catch(function (error) {
            if (token === openToken) {
                panel.querySelector('.panelLoading').textContent = error.message;
            }
        });
    }

    document.addEventListener('click', function (event) {
        var opener = event.target.closest('[data-panel]');

        if (opener && !event.defaultPrevented) {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.button === 1) {
                return;
            }

            if (opener.tagName === 'TR' && event.target.closest('a, button, input, select, textarea, label, form, .rowMenu')) {
                return;
            }

            event.preventDefault();
            closeRowMenus(null);
            openPanel(opener.getAttribute('data-panel'));
            return;
        }

        var closer = event.target.closest('[data-panel-close]');

        if (closer && panel.contains(closer)) {
            event.preventDefault();
            closePanel(false);
        }
    });

    backdrop.addEventListener('click', function () {
        closePanel(false);
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && panel.classList.contains('is-open')) {
            closePanel(false);
        }
    });

    panel.addEventListener('input', function () {
        dirty = true;
    });

    panel.addEventListener('change', function () {
        dirty = true;
    });

    function fieldFor(form, key) {
        var parts = key.split('.');
        var name = parts[0] + parts.slice(1).map(function (part) {
            return '[' + part + ']';
        }).join('');

        return form.querySelector('[name="' + name + '"]') || form.querySelector('[name="' + name + '[]"]');
    }

    function clearErrors(form) {
        form.querySelectorAll('.formError[data-js]').forEach(function (node) {
            node.remove();
        });

        panel.querySelectorAll('.panelErrors').forEach(function (node) {
            node.remove();
        });
    }

    function showErrors(form, errors, fallback) {
        clearErrors(form);
        var loose = [];
        var keys = errors ? Object.keys(errors) : [];

        keys.forEach(function (key) {
            var messages = errors[key] || [];
            var input = fieldFor(form, key);
            var holder = input ? input.closest('.field') : null;

            if (holder) {
                var note = document.createElement('span');
                note.className = 'formError';
                note.setAttribute('data-js', '1');
                note.textContent = messages[0];
                holder.appendChild(note);
            } else {
                loose.push(messages[0]);
            }
        });

        var banner = document.createElement('p');
        banner.className = 'formError panelErrors';
        banner.innerHTML = loose.length
            ? loose.map(escapeHtml).join('<br>')
            : escapeHtml(fallback || 'Fix the highlighted fields.');

        var bodyEl = panel.querySelector('.panelBody');

        if (bodyEl) {
            bodyEl.insertBefore(banner, bodyEl.firstChild);
            bodyEl.scrollTop = 0;
        }

        var firstBad = form.querySelector('.formError[data-js]');

        if (firstBad) {
            firstBad.scrollIntoView({ block: 'center', behavior: 'smooth' });
        }
    }

    function setBusy(busy) {
        panel.querySelectorAll('.panelFoot button, .panelFoot a').forEach(function (control) {
            if (busy) {
                control.setAttribute('data-was-disabled', control.disabled ? '1' : '0');
                control.disabled = true;
            } else if (control.getAttribute('data-was-disabled') === '0') {
                control.disabled = false;
            }
        });
    }

    panel.addEventListener('submit', function (event) {
        var form = event.target;

        if (!form || form.tagName !== 'FORM' || form.hasAttribute('data-no-ajax')) {
            return;
        }

        event.preventDefault();
        setBusy(true);

        var data = new FormData(form);

        fetch(form.getAttribute('action') || window.location.href, {
            method: 'POST',
            credentials: 'same-origin',
            body: data,
            headers: {
                'X-Panel': '1',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrf,
                'Accept': 'application/json'
            }
        }).then(function (response) {
            return response.json().catch(function () {
                return {};
            }).then(function (payload) {
                return { status: response.status, ok: response.ok, payload: payload };
            });
        }).then(function (result) {
            if (result.ok && result.payload.redirect) {
                dirty = false;
                window.location.href = result.payload.redirect;
                return;
            }

            setBusy(false);

            if (result.status === 422) {
                showErrors(form, result.payload.errors, result.payload.message);
                return;
            }

            if (result.status === 419) {
                showErrors(form, null, 'This page expired. Reload and try again.');
                return;
            }

            showErrors(form, null, result.payload.message || 'Something went wrong. Please try again.');
        }).catch(function () {
            setBusy(false);
            showErrors(form, null, 'Could not reach the server. Please try again.');
        });
    });
})();
