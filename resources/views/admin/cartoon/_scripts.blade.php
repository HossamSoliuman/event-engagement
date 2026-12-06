{{-- Cartoon console behaviour: status polling for cards in line, plus the admin-only sponsor tools. --}}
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

        document.addEventListener('input', event => {
            const picker = event.target.closest('input[type="color"][data-ct-target]');
            if (picker) {
                document.getElementById(picker.dataset.ctTarget).value = picker.value;
            }
        });

        document.addEventListener('change', event => {
            const box = event.target.closest('[data-ct-placements] input[type="checkbox"]');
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

        function ctToggleAdd() {
            const form = document.getElementById('ctAddSponsor');
            if (form) {
                form.style.display = form.style.display === 'none' ? '' : 'none';
            }
        }

        function ctToggleEdit(id) {
            const form = document.getElementById(`ct-edit-${id}`);
            if (form) {
                form.style.display = form.style.display === 'none' ? '' : 'none';
            }
        }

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
