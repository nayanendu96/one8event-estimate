(function () {
    'use strict';

    var card = document.getElementById('quoDetails');

    if (!card) {
        return;
    }

    var id = card.getAttribute('data-id') || '';
    var csrf = document.querySelector('meta[name="csrf-token"]');
    var token = csrf ? csrf.getAttribute('content') : '';
    var stateEl = card.querySelector('.quoDetailsState');
    var hintEl = card.querySelector('.quoDetailsHint');
    var statusGroup = card.querySelector('.quoStatus');
    var pills = Array.prototype.slice.call(card.querySelectorAll('.quoStatusPill'));
    var stateTimer = null;

    // ---------- shared helpers ----------

    function setState(kind, text) {
        if (!stateEl) {
            return;
        }

        window.clearTimeout(stateTimer);
        stateEl.textContent = text || '';
        stateEl.className = 'quoDetailsState' + (kind ? ' is-' + kind : '');

        if (kind === 'saved' || kind === 'error') {
            stateTimer = window.setTimeout(function () {
                stateEl.textContent = '';
                stateEl.className = 'quoDetailsState';
            }, 2200);
        }
    }

    function request(method, url, payload) {
        var options = {
            method: method,
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': token,
                'X-Requested-With': 'XMLHttpRequest'
            }
        };

        if (payload) {
            options.body = JSON.stringify(payload);
        }

        return fetch(url, options).then(function (response) {
            return response.json().catch(function () {
                return {};
            }).then(function (data) {
                if (!response.ok || data.success === false) {
                    var message = data && data.error;

                    if (!message && data && data.errors) {
                        var first = Object.keys(data.errors).map(function (key) {
                            return data.errors[key] && data.errors[key][0];
                        }).filter(Boolean)[0];
                        message = first;
                    }

                    throw new Error(message || (data && data.message) || 'Save failed');
                }

                if (data.updated_at) {
                    document.dispatchEvent(new CustomEvent('estimate:updated-at', {
                        detail: { updated_at: data.updated_at }
                    }));
                }

                return data;
            });
        });
    }

    function post(url, payload) {
        return request('POST', url, payload);
    }

    // ---------- contact person ----------

    var contactBox = card.querySelector('.quoContact');
    var contact = null;

    if (contactBox) {
        contact = {
            box: contactBox,
            button: contactBox.querySelector('.quoContactBtn'),
            nameEl: contactBox.querySelector('.quoContactName'),
            phoneEl: contactBox.querySelector('.quoContactPhone'),
            menu: contactBox.querySelector('.quoContactMenu'),
            list: contactBox.querySelector('.quoContactList'),
            saveCurrent: contactBox.querySelector('.quoContactSaveCurrent'),
            newButton: contactBox.querySelector('.quoContactNew'),
            form: contactBox.querySelector('.quoContactForm'),
            nameInput: contactBox.querySelector('.quoContactNameInput'),
            phoneInput: contactBox.querySelector('.quoContactPhoneInput'),
            error: contactBox.querySelector('.quoContactError'),
            help: card.querySelector('.quoContactHelp'),
            partyId: contactBox.getAttribute('data-party-id') || '',
            partyName: contactBox.getAttribute('data-party-name') || '',
            contacts: null,
            busy: false
        };

        contact.owner = (contact.nameEl.textContent || '').trim();
        contact.phone = (contact.phoneEl.textContent || '').trim();
    }

    function digits(value) {
        return String(value || '').replace(/\D+/g, '');
    }

    function contactIsCurrent(item) {
        if (!contact.owner || item.name.trim().toLowerCase() !== contact.owner.toLowerCase()) {
            return false;
        }

        return !contact.phone || !item.phone || digits(item.phone) === digits(contact.phone);
    }

    function contactsUrl() {
        return (card.getAttribute('data-contacts-base') || '') + '/' + encodeURIComponent(contact.partyId) + '/contacts';
    }

    function contactReady() {
        return id !== '' && contact.partyId !== '';
    }

    function paintContactButton() {
        contact.nameEl.textContent = contact.owner;
        contact.phoneEl.textContent = contact.phone;
        contact.box.classList.toggle('is-empty', contact.owner === '' && contact.phone === '');
        contact.button.disabled = !contactReady();

        if (contact.help) {
            contact.help.hidden = !(id !== '' && contact.partyId === '');
        }
    }

    function closeContactMenu() {
        contact.menu.hidden = true;
        contact.form.hidden = true;
        contact.newButton.hidden = false;
        contact.button.setAttribute('aria-expanded', 'false');
        contact.error.hidden = true;
    }

    function showContactError(message) {
        contact.error.textContent = message || '';
        contact.error.hidden = !message;
    }

    function renderContacts() {
        var items = contact.contacts || [];
        var hasCurrent = false;

        contact.list.innerHTML = '';

        items.forEach(function (item) {
            var option = document.createElement('button');
            var current = contactIsCurrent(item);
            var name = document.createElement('span');
            var phone = document.createElement('span');

            hasCurrent = hasCurrent || current;
            option.type = 'button';
            option.className = 'quoContactOption' + (current ? ' is-current' : '');
            option.setAttribute('role', 'option');
            option.setAttribute('aria-selected', current ? 'true' : 'false');
            name.className = 'quoContactOptionName';
            name.textContent = item.name;
            phone.className = 'quoContactOptionPhone';
            phone.textContent = item.phone || 'No phone';
            option.appendChild(name);
            option.appendChild(phone);
            option.addEventListener('click', function () {
                chooseContact(item.name, item.phone);
            });
            contact.list.appendChild(option);
        });

        if (!items.length) {
            var empty = document.createElement('p');
            empty.className = 'quoContactEmpty';
            empty.textContent = (contact.partyName || 'This organisation') + ' has no contact people yet.';
            contact.list.appendChild(empty);
        }

        if (contact.owner !== '' || contact.phone !== '') {
            var clear = document.createElement('button');
            clear.type = 'button';
            clear.className = 'quoContactOption quoContactClear';
            clear.textContent = 'No contact person';
            clear.addEventListener('click', function () {
                chooseContact('', '');
            });
            contact.list.appendChild(clear);
        }

        // An owner typed in before contacts existed: offer to keep it on the party.
        if (contact.owner !== '' && !hasCurrent) {
            contact.saveCurrent.textContent = 'Save "' + contact.owner + '" to ' + (contact.partyName || 'party') + ' contacts';
            contact.saveCurrent.hidden = false;
        } else {
            contact.saveCurrent.hidden = true;
        }
    }

    function loadContacts() {
        contact.list.innerHTML = '';
        var loading = document.createElement('p');
        loading.className = 'quoContactEmpty';
        loading.textContent = 'Loading...';
        contact.list.appendChild(loading);

        return request('GET', contactsUrl()).then(function (data) {
            contact.contacts = Array.isArray(data.contacts) ? data.contacts : [];
            renderContacts();
        }).catch(function (error) {
            contact.list.innerHTML = '';
            var failed = document.createElement('p');
            failed.className = 'quoContactEmpty';
            failed.textContent = error.message || 'Could not load contacts.';
            contact.list.appendChild(failed);
        });
    }

    function openContactMenu() {
        if (!contactReady() || contact.busy) {
            return;
        }

        contact.menu.hidden = false;
        contact.button.setAttribute('aria-expanded', 'true');
        loadContacts();
    }

    function chooseContact(name, phone) {
        if (contact.busy || id === '') {
            return Promise.resolve();
        }

        name = String(name || '').trim();
        phone = String(phone || '').trim();

        if (name === contact.owner && phone === contact.phone) {
            closeContactMenu();
            return Promise.resolve();
        }

        contact.busy = true;
        contact.button.classList.add('is-saving');
        setState('saving', 'Saving...');

        // Owner first, phone second: each save refreshes the quotation's version stamp.
        return post(card.getAttribute('data-fields-url'), { id: id, field: 'project_owner', value: name }).then(function () {
            return post(card.getAttribute('data-phone-url'), { id: id, phone: phone });
        }).then(function () {
            contact.owner = name;
            contact.phone = phone;
            paintContactButton();
            closeContactMenu();
            setState('saved', 'Saved');
        }).catch(function (error) {
            setState('error', error.message || 'Save failed');
        }).then(function () {
            contact.busy = false;
            contact.button.classList.remove('is-saving');
        });
    }

    function addContact(name, phone) {
        return post(contactsUrl(), { name: name, phone: phone }).then(function (data) {
            contact.contacts = Array.isArray(data.contacts) ? data.contacts : contact.contacts;
            return data.contact;
        });
    }

    if (contact) {
        contact.button.addEventListener('click', function () {
            if (contact.menu.hidden) {
                openContactMenu();
            } else {
                closeContactMenu();
            }
        });

        contact.newButton.addEventListener('click', function () {
            contact.form.hidden = false;
            contact.newButton.hidden = true;
            showContactError('');
            contact.nameInput.value = '';
            contact.phoneInput.value = '';
            contact.nameInput.focus();
        });

        contact.form.querySelector('.quoContactCancel').addEventListener('click', function () {
            contact.form.hidden = true;
            contact.newButton.hidden = false;
            showContactError('');
        });

        contact.form.addEventListener('submit', function (event) {
            event.preventDefault();

            var name = contact.nameInput.value.trim();
            var phone = contact.phoneInput.value.trim();
            var submit = contact.form.querySelector('[type="submit"]');

            if (name === '') {
                showContactError('Enter the contact person\'s name.');
                contact.nameInput.focus();
                return;
            }

            submit.disabled = true;
            showContactError('');

            addContact(name, phone).then(function (created) {
                return chooseContact(created.name, created.phone);
            }).catch(function (error) {
                showContactError(error.message || 'Could not add the contact.');
            }).then(function () {
                submit.disabled = false;
            });
        });

        contact.saveCurrent.addEventListener('click', function () {
            contact.saveCurrent.disabled = true;

            addContact(contact.owner, contact.phone).then(function () {
                renderContacts();
                setState('saved', 'Saved to contacts');
            }).catch(function (error) {
                setState('error', error.message || 'Could not save the contact.');
            }).then(function () {
                contact.saveCurrent.disabled = false;
            });
        });

        document.addEventListener('mousedown', function (event) {
            if (!contact.menu.hidden && !contact.box.contains(event.target)) {
                closeContactMenu();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !contact.menu.hidden) {
                closeContactMenu();
                contact.button.focus();
            }
        });

        // The organisation chooser on the paper announces its choice.
        document.addEventListener('estimate:party-changed', function (event) {
            var detail = event.detail || {};
            var next = detail.id ? String(detail.id) : '';

            if (next === contact.partyId) {
                return;
            }

            contact.partyId = next;
            contact.partyName = detail.name || '';
            contact.contacts = null;
            closeContactMenu();
            paintContactButton();
        });

        paintContactButton();
    }

    // ---------- status ----------

    function setEnabled(on) {
        pills.forEach(function (pill) {
            pill.disabled = !on;
        });

        if (hintEl) {
            hintEl.hidden = on;
        }

        if (contact) {
            paintContactButton();
        }
    }

    if (statusGroup) {
        statusGroup.addEventListener('click', function (event) {
            var pill = event.target.closest('.quoStatusPill');

            if (!pill || pill.disabled || pill.classList.contains('is-active') || statusGroup.classList.contains('is-saving') || id === '') {
                return;
            }

            var previous = statusGroup.querySelector('.quoStatusPill.is-active');

            function mark(active) {
                pills.forEach(function (item) {
                    var on = item === active;
                    item.classList.toggle('is-active', on);
                    item.setAttribute('aria-pressed', on ? 'true' : 'false');
                });
            }

            statusGroup.classList.add('is-saving');
            setState('saving', 'Saving...');

            post(card.getAttribute('data-status-url'), { id: id, status: pill.getAttribute('data-status') }).then(function () {
                mark(pill);
                statusGroup.classList.remove('is-saving');
                setState('saved', 'Saved');
            }).catch(function (error) {
                statusGroup.classList.remove('is-saving');
                mark(previous);
                setState('error', error.message || 'Save failed');
            });
        });
    }

    // ---------- first save / reset ----------

    document.addEventListener('estimate:saved', function (event) {
        var detail = event.detail || {};
        var next = detail.id || '';

        id = next;
        card.setAttribute('data-id', next);
        setEnabled(next !== '');

        var number = document.querySelector('.quoBarNumber');
        var title = document.querySelector('.quoBarTitleText');

        if (title) {
            title.textContent = next === '' ? 'New quotation' : 'Quotation';
        }

        if (number && detail.quotation_number) {
            number.textContent = detail.quotation_number;
            number.hidden = false;
        } else if (number && next === '') {
            number.hidden = true;
        }
    });
})();
