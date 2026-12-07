{{-- Cartoon console behaviour: status polling for cards in line, plus the admin-only tabs, dialogs, settings and sponsor tools. --}}
@push('scripts')
    <script>
        (() => {
            const statusUrl = @json(route($routePrefix . 'cartoon.status', $event));
            const waiting = () => [...document.querySelectorAll('.ct-card[data-status="pending"], .ct-card[data-status="processing"]')];
            let timer = null;

            async function poll() {
                const cards = waiting();
                if (!cards.length) {
                    timer = null;
                    return;
                }
                try {
                    const params = new URLSearchParams();
                    cards.forEach(card => params.append('ids[]', card.dataset.cartoon));
                    const response = await fetch(`${statusUrl}?${params}`, { headers: { Accept: 'application/json' } });
                    if (response.ok) {
                        const data = await response.json();
                        data.cartoons.forEach(cartoon => {
                            const card = document.querySelector(`.ct-card[data-cartoon="${cartoon.id}"]`);
                            if (card && card.dataset.status !== cartoon.status) {
                                card.outerHTML = cartoon.html;
                            }
                        });
                        Object.entries(data.counts || {}).forEach(([key, value]) => {
                            document.querySelectorAll(`[data-count="${key}"]`).forEach(el => el.textContent = value.toLocaleString());
                        });
                        window.lucide?.createIcons();
                    }
                } catch {
                    // Try again on the next tick.
                }
                timer = setTimeout(poll, 5000);
            }

            if (waiting().length) {
                timer = setTimeout(poll, 4000);
            }
        })();

        (() => {
            const tabs = [...document.querySelectorAll('[data-ct-tab]')];
            if (!tabs.length) {
                return;
            }
            const panels = [...document.querySelectorAll('[data-ct-panel]')];

            function activate(name) {
                tabs.forEach(tab => {
                    const active = tab.dataset.ctTab === name;
                    tab.classList.toggle('active', active);
                    tab.setAttribute('aria-selected', active ? 'true' : 'false');
                    tab.tabIndex = active ? 0 : -1;
                });
                panels.forEach(panel => panel.hidden = panel.dataset.ctPanel !== name);
            }

            function show(name) {
                activate(name);
                history.replaceState(null, '', `#ct-${name}`);
            }

            function follow() {
                const id = decodeURIComponent(location.hash.slice(1));
                const target = id ? document.getElementById(id) : null;
                const panel = target?.closest('[data-ct-panel]');
                if (!panel) {
                    return;
                }
                activate(panel.dataset.ctPanel);
                if (target.parentElement === panel) {
                    return;
                }
                requestAnimationFrame(() => {
                    target.scrollIntoView({ block: 'center' });
                    target.classList.add('ct-flash');
                    setTimeout(() => target.classList.remove('ct-flash'), 1700);
                });
            }

            tabs.forEach(tab => tab.addEventListener('click', () => show(tab.dataset.ctTab)));

            document.querySelector('.ct-tabs').addEventListener('keydown', event => {
                const index = tabs.indexOf(document.activeElement);
                if (index < 0 || !['ArrowLeft', 'ArrowRight'].includes(event.key)) {
                    return;
                }
                const next = tabs[(index + (event.key === 'ArrowRight' ? 1 : -1) + tabs.length) % tabs.length];
                next.focus();
                show(next.dataset.ctTab);
            });

            document.addEventListener('click', event => {
                const go = event.target.closest('[data-ct-go]');
                if (go) {
                    show(go.dataset.ctGo);
                    document.querySelector('.ct-tabs').scrollIntoView({ block: 'nearest', behavior: 'smooth' });
                }
            });

            window.addEventListener('hashchange', follow);
            follow();
        })();

        (() => {
            let pressedOn = null;

            document.addEventListener('click', event => {
                const opener = event.target.closest('[data-ct-open]');
                const dialog = opener ? document.getElementById(opener.dataset.ctOpen) : null;
                if (dialog) {
                    dialog.showModal();
                    dialog.querySelector('.form-control')?.focus();
                    return;
                }
                event.target.closest('[data-ct-close]')?.closest('dialog')?.close();
            });

            document.querySelectorAll('.ct-modal').forEach(dialog => {
                dialog.addEventListener('mousedown', event => pressedOn = event.target);
                dialog.addEventListener('click', event => {
                    if (event.target === dialog && pressedOn === dialog) {
                        dialog.close();
                    }
                });
            });

            const reopen = document.querySelector('.ct-modal[data-ct-autoopen]');
            if (reopen) {
                document.querySelector('[data-ct-tab="sponsors"]')?.click();
                reopen.showModal();
            }
        })();

        document.addEventListener('input', event => {
            const picker = event.target.closest('input[type="color"][data-ct-target]');
            if (picker) {
                document.getElementById(picker.dataset.ctTarget).value = picker.value;
                return;
            }
            const text = event.target.closest('.ct-color input[type="text"]');
            if (text && /^#[0-9a-f]{6}$/i.test(text.value)) {
                text.parentElement.querySelector('input[type="color"]').value = text.value.toLowerCase();
            }
        });

        document.addEventListener('change', event => {
            const field = event.target;
            if (field.matches('[data-ct-role]')) {
                field.form.querySelector('[data-ct-placement-group]').hidden = field.value === @json(\App\Models\CartoonSponsor::ROLE_CO);
            }
            if (field.matches('[data-ct-frame-toggle]')) {
                field.form.querySelector('[data-ct-frame-options]').hidden = !field.checked;
            }
            if (field.matches('[data-ct-frame-source]')) {
                field.form.querySelector('[data-ct-custom-color]').hidden = field.value !== 'custom';
            }

            const box = field.closest('[data-ct-placements] input[type="checkbox"]');
            if (!box || !box.checked) {
                return;
            }
            const group = box.closest('[data-ct-placements]');
            if (box.hasAttribute('data-ct-frame-only')) {
                group.querySelectorAll('input[type="checkbox"]:not([data-ct-frame-only])').forEach(other => other.checked = false);
            } else {
                group.querySelector('[data-ct-frame-only]').checked = false;
            }
        });

        document.addEventListener('click', event => {
            const bulk = event.target.closest('[data-ct-check-all], [data-ct-check-none]');
            if (!bulk) {
                return;
            }
            const checked = bulk.hasAttribute('data-ct-check-all');
            const boxes = bulk.closest('form').querySelectorAll(`input[name="${bulk.dataset.ctCheckAll ?? bulk.dataset.ctCheckNone}"]`);
            boxes.forEach(box => box.checked = checked);
            boxes[0]?.dispatchEvent(new Event('change', { bubbles: true }));
        });

        (() => {
            const form = document.querySelector('[data-ct-settings]');
            if (!form) {
                return;
            }
            const note = form.querySelector('[data-ct-dirty-note]');
            const snapshot = () => new URLSearchParams(new FormData(form)).toString();
            const saved = form.hasAttribute('data-ct-start-dirty') ? null : snapshot();
            const check = () => {
                const dirty = snapshot() !== saved;
                note.hidden = !dirty;
                form.classList.toggle('is-dirty', dirty);
            };
            form.addEventListener('input', check);
            form.addEventListener('change', check);
            check();
        })();

        (() => {
            const form = document.querySelector('[data-ct-settings]');
            if (!form) {
                return;
            }
            const field = selector => form.querySelector(selector);
            const frame = field('[data-ct-frame-preview]');
            const phone = field('[data-ct-phone]');
            const limits = field('[data-ct-limits]');
            const money = amount => '$' + amount.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            const plural = (count, word) => `<strong>${count.toLocaleString('en-US')}</strong> ${word}${count === 1 ? '' : 's'}`;

            function frameColor() {
                const source = field('[data-ct-frame-source]:checked')?.value;
                const custom = field('#ctFrameColor').value.trim();
                if (source === 'custom') {
                    return /^#(?:[0-9a-f]{3}){1,2}$/i.test(custom) ? custom : frame.dataset.colorEvent;
                }
                return source === 'event' ? frame.dataset.colorEvent : frame.dataset.colorSponsor;
            }

            function renderPhone() {
                const lang = phone.dataset.lang;
                phone.querySelectorAll('[data-ct-phone-lang]').forEach(button => {
                    button.classList.toggle('active', button.dataset.ctPhoneLang === lang);
                    button.setAttribute('aria-pressed', button.dataset.ctPhoneLang === lang ? 'true' : 'false');
                });
                phone.querySelectorAll('[data-en]').forEach(text => text.textContent = text.dataset[lang]);
                phone.querySelector('[data-ct-consent-text]').textContent = field(`[data-ct-consent="${lang}"]`).value.trim();
            }

            function renderLimits() {
                const perGuest = Math.max(1, parseInt(field('#ctGuestLimit').value, 10) || 1);
                const eventCap = Math.max(0, parseInt(field('#ctEventLimit').value, 10) || 0);
                const cost = parseFloat(limits.dataset.cost);

                limits.querySelector('[data-ct-limit-guest]').innerHTML = `Each guest can make ${plural(perGuest, 'cartoon')}`;
                limits.querySelector('[data-ct-limit-dots]').innerHTML = '<span></span>'.repeat(Math.min(perGuest, 10)) + (perGuest > 10 ? `<em>+${perGuest - 10}</em>` : '');
                const hourlyCap = Math.max(0, parseInt(field('#ctHourlyLimit').value, 10) || 0);
                limits.querySelector('[data-ct-limit-event]').innerHTML = eventCap
                    ? `The event stops after ${plural(eventCap, 'cartoon')}`
                    : 'Set a cap for the whole event';
                limits.querySelector('[data-ct-limit-hourly]').innerHTML = hourlyCap
                    ? `At most ${plural(hourlyCap, 'cartoon')} an hour`
                    : 'Set a cap per hour';

                const costLine = limits.querySelector('[data-ct-limit-cost]');
                if (costLine && !Number.isNaN(cost)) {
                    costLine.innerHTML = `About <strong>${money(cost)}</strong> per cartoon`
                        + (eventCap ? `, up to <strong>${money(cost * eventCap)}</strong> for the event` : '');
                }
            }

            function render() {
                frame.classList.toggle('is-bare', !field('[data-ct-frame-toggle]').checked);
                frame.style.setProperty('--ct-frame', frameColor());
                field('[data-ct-fp-co]').hidden = !field('[data-ct-co-toggle]').checked;
                field('[data-ct-bubble-preview]').classList.toggle('is-off', !field('[data-ct-bubble-toggle]').checked);
                field('[data-ct-flow]').classList.toggle('is-off', !field('[data-ct-queue-toggle]').checked);
                renderPhone();
                renderLimits();
            }

            phone.addEventListener('click', event => {
                const button = event.target.closest('[data-ct-phone-lang]');
                if (button) {
                    phone.dataset.lang = button.dataset.ctPhoneLang;
                    renderPhone();
                }
            });
            form.addEventListener('focusin', event => {
                const consent = event.target.closest('[data-ct-consent]');
                if (consent && phone.dataset.lang !== consent.dataset.ctConsent) {
                    phone.dataset.lang = consent.dataset.ctConsent;
                    renderPhone();
                }
            });
            document.addEventListener('input', event => form.contains(event.target) && render());
            form.addEventListener('change', render);
            render();
        })();

        (() => {
            const list = document.querySelector('.ct-sponsor-list');
            if (!list) {
                return;
            }
            const rows = () => [...list.querySelectorAll('.ct-sponsor')];
            const order = () => rows().map(row => Number(row.dataset.id));
            let drag = null;

            function showError(message) {
                const box = document.querySelector('.ct-order-error');
                box.querySelector('.ct-order-error-text').textContent = message;
                box.style.display = message ? '' : 'none';
            }

            async function save() {
                try {
                    const response = await fetch(list.dataset.reorderUrl, {
                        method: 'PUT',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                        },
                        body: JSON.stringify({ order: order() }),
                    });
                    if (response.status === 419) {
                        return showError('Your session expired, so the new order was not saved.');
                    }
                    const data = await response.json().catch(() => ({}));
                    showError(response.ok ? '' : (data.message || 'The new order could not be saved.'));
                } catch {
                    showError('No connection, so the new order was not saved.');
                }
            }

            function update() {
                const pointer = drag.clientY + window.scrollY;
                let offset = pointer - drag.startY;
                let next = drag.row.nextElementSibling;
                let prev = drag.row.previousElementSibling;
                while (next?.matches('.ct-sponsor') && offset > next.offsetHeight / 2) {
                    drag.row.before(next);
                    drag.startY += next.offsetHeight;
                    offset = pointer - drag.startY;
                    next = drag.row.nextElementSibling;
                }
                while (prev?.matches('.ct-sponsor') && offset < -prev.offsetHeight / 2) {
                    drag.row.after(prev);
                    drag.startY -= prev.offsetHeight;
                    offset = pointer - drag.startY;
                    prev = drag.row.previousElementSibling;
                }
                drag.row.style.transform = `translateY(${offset}px)`;
            }

            function end() {
                if (!drag) {
                    return;
                }
                const { row, startOrder } = drag;
                drag = null;
                document.body.classList.remove('ct-sorting');
                row.style.transition = 'transform .18s ease';
                row.style.transform = '';
                setTimeout(() => row.classList.remove('ct-dragging'), 180);
                if (order().join() !== startOrder) {
                    save();
                }
            }

            list.addEventListener('pointerdown', event => {
                const handle = event.target.closest('.ct-drag');
                if (!handle || event.button !== 0 || drag) {
                    return;
                }
                event.preventDefault();
                handle.setPointerCapture(event.pointerId);
                const row = handle.closest('.ct-sponsor');
                row.style.transition = 'none';
                row.classList.add('ct-dragging');
                document.body.classList.add('ct-sorting');
                drag = { row, clientY: event.clientY, startY: event.clientY + window.scrollY, startOrder: order().join() };
            });
            list.addEventListener('pointermove', event => {
                if (drag) {
                    drag.clientY = event.clientY;
                    update();
                }
            });
            list.addEventListener('pointerup', end);
            list.addEventListener('pointercancel', end);
            list.addEventListener('lostpointercapture', end);
        })();
    </script>
@endpush
