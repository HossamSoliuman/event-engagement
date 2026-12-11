@extends('layouts.admin')
@section('title', 'Events')
@section('page-title', 'Events')
@section('topbar-actions')
    <a href="{{ route('admin.events.create') }}" class="btn btn-primary btn-sm">+ New Event</a>
@endsection

@push('styles')
    <style>
        [x-cloak] { display: none !important; }
        html { scrollbar-gutter: stable; }

        /* Toolbar */
        .el-toolbar { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 16px; }
        .el-filters { display: flex; gap: 4px; padding: 5px; background: var(--card); border: 1px solid var(--border); border-radius: 12px; }
        .el-filter { display: inline-flex; align-items: center; justify-content: center; gap: 7px; height: 34px; padding: 0 15px; border: none; border-radius: 8px; background: none; color: var(--muted); font: 600 13px 'DM Sans', sans-serif; white-space: nowrap; cursor: pointer; transition: color .15s, background .15s; }
        .el-filter:hover { color: var(--text); background: rgba(255, 255, 255, .04); }
        .el-filter.active:not(.is-left), .el-filter.is-next { color: #fff; background: var(--red); }
        .el-count { min-width: 20px; padding: 1px 6px; border-radius: 10px; background: rgba(255, 255, 255, .08); font-size: 11px; font-variant-numeric: tabular-nums; text-align: center; }
        .el-filter.active:not(.is-left) .el-count, .el-filter.is-next .el-count { background: rgba(255, 255, 255, .22); }
        .el-select-ended { margin-left: auto; height: 46px; padding: 0 14px; border: 1px solid var(--border); border-radius: 12px; background: var(--card); }
        .el-search { width: 300px; }
        .el-search .form-control { height: 46px; padding-right: 40px; border-radius: 12px; background: var(--card); }
        .el-search-clear { position: absolute; right: 9px; top: 9px; display: grid; place-items: center; width: 28px; height: 28px; border: none; border-radius: 7px; background: none; color: var(--muted); cursor: pointer; }
        .el-search-clear:hover { color: var(--text); background: rgba(255, 255, 255, .06); }

        /* List */
        .el.has-float { padding-bottom: 72px; }
        .el-list { transition: opacity .15s; }
        .el-list.is-loading { opacity: .5; }
        .el-row { position: relative; display: grid; grid-template-columns: 18px minmax(0, 1fr) 190px 62px 56px 56px 148px 170px; align-items: center; gap: 16px; min-height: 68px; padding: 10px 18px; border-bottom: 1px solid rgba(255, 255, 255, .05); transition: background .15s; }
        .el-row:last-child { border-bottom: none; border-radius: 0 0 11px 11px; }
        .el-row:not(.el-head):hover { background: rgba(255, 255, 255, .025); }
        .el-row.is-selected, .el-row.is-selected:hover { background: rgba(255, 61, 0, .07); }
        .el-head { min-height: 42px; padding-block: 0; border-bottom-color: var(--border); color: var(--muted); font-size: 11px; font-weight: 600; }

        .el-check { position: relative; z-index: 1; display: grid; place-items: center; margin: -14px; padding: 14px; cursor: pointer; }
        .el-check input { appearance: none; display: grid; place-items: center; width: 18px; height: 18px; margin: 0; border: 1.5px solid #3a3a5c; border-radius: 5px; background: var(--dark); cursor: pointer; transition: border-color .15s, background .15s; }
        .el-check:hover input { border-color: var(--muted); }
        .el-check input:checked, .el-check input:indeterminate { border-color: var(--red); background: var(--red); }
        .el-check input:checked::before { content: ''; width: 9px; height: 5px; margin-top: -2px; border: solid #fff; border-width: 0 0 2px 2px; transform: rotate(-45deg); }
        .el-check input:indeterminate::before { content: ''; width: 8px; height: 2px; border-radius: 1px; background: #fff; }

        .el-c-event { display: flex; align-items: center; gap: 13px; min-width: 0; }
        .el-tile { display: grid; place-items: center; flex-shrink: 0; width: 42px; height: 42px; border-radius: 11px; background: color-mix(in srgb, var(--tile) 20%, var(--card2)); box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--tile) 35%, transparent); color: color-mix(in srgb, var(--tile) 50%, #fff); font: 800 12px 'Syne', sans-serif; }
        .el-row.is-archived .el-tile { filter: grayscale(1); opacity: .55; }
        .el-title { min-width: 0; }
        .el-name { display: flex; align-items: center; gap: 9px; }
        .el-name a { overflow: hidden; color: var(--text); font-size: 14px; font-weight: 600; text-overflow: ellipsis; white-space: nowrap; }
        .el-name a::after { content: ''; position: absolute; inset: 0; border-radius: inherit; }
        .el-name a:focus-visible { outline: none; }
        .el-name a:focus-visible::after { outline: 2px solid var(--red); outline-offset: -2px; }
        .el-name .badge { flex-shrink: 0; }
        .el-slug { margin-top: 2px; overflow: hidden; color: var(--muted); font-size: 12px; text-overflow: ellipsis; white-space: nowrap; }

        .el-row.is-busy { opacity: .35; pointer-events: none; }
        .el-c-modules { display: flex; flex-wrap: wrap; gap: 6px 8px; color: #9a9ac0; }
        .el-head .el-c-modules { color: inherit; }
        .el-c-modules span { position: relative; z-index: 1; line-height: 0; }
        .el-c-num { font-variant-numeric: tabular-nums; text-align: right; }
        .el-c-num b { font-weight: 600; }
        .el-c-num.is-zero b { color: var(--muted); font-weight: 400; }
        .el-unit { position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%); }
        .el-pending { position: relative; z-index: 1; display: table; margin: 3px 0 0 auto; padding: 1px 7px; border-radius: 9px; background: rgba(255, 61, 0, .16); color: #ff7a52; font-size: 11px; font-weight: 700; white-space: nowrap; }
        .el-pending:hover { background: var(--red); color: #fff; }
        .el-meta { display: contents; }
        .el-c-date { padding-left: 8px; }
        .el-meta .el-c-date { font-size: 12.5px; }
        .el-ended { display: block; margin-top: 2px; color: var(--gold); font-size: 11px; font-weight: 600; }

        /* Row actions */
        .el-actions { position: relative; z-index: 1; display: flex; align-items: center; justify-content: flex-end; gap: 4px; }
        .el-actions.is-open { z-index: 30; }
        .el-actions .btn { margin-right: 4px; }
        .el-icon-btn { display: grid; place-items: center; flex-shrink: 0; width: 32px; height: 32px; border: none; border-radius: 8px; background: none; color: var(--muted); cursor: pointer; transition: color .15s, background .15s; }
        .el-icon-btn:hover, .el-icon-btn[aria-expanded="true"] { color: var(--text); background: rgba(255, 255, 255, .07); }
        .el-icon-btn:focus-visible, .el-filter:focus-visible, .el-search-clear:focus-visible, .el-menu :is(a, button):focus-visible, .el-check input:focus-visible { outline: 2px solid var(--red); outline-offset: 1px; }
        .el-menu { position: absolute; right: 0; top: calc(100% + 6px); min-width: 186px; padding: 6px; border: 1px solid #34345a; border-radius: 12px; background: var(--card2); box-shadow: 0 18px 50px rgba(0, 0, 0, .5); }
        .el-menu.is-up { top: auto; bottom: calc(100% + 6px); }
        .el-menu :is(a, button) { display: flex; align-items: center; gap: 10px; width: 100%; padding: 9px 11px; border: none; border-radius: 8px; background: none; color: var(--text); font: 500 13px 'DM Sans', sans-serif; text-align: left; cursor: pointer; }
        .el-menu :is(a, button):hover { background: rgba(255, 255, 255, .06); }
        .el-menu .lucide-icon { color: var(--muted); }
        .el-menu-danger { margin-top: 6px; padding-top: 6px; border-top: 1px solid var(--border); }
        .el-menu-danger button, .el-menu-danger .lucide-icon { color: #f87171; }
        .el-menu-danger button:hover { background: rgba(239, 68, 68, .12); }

        .el-empty-actions { display: flex; flex-wrap: wrap; justify-content: center; gap: 8px; margin-top: 16px; }

        /* Selection bar and undo message */
        .el-float { position: fixed; left: var(--sidebar); right: 0; bottom: 22px; z-index: 90; display: flex; flex-direction: column; align-items: center; gap: 8px; padding: 0 16px; pointer-events: none; }
        .el-bar { display: flex; align-items: center; gap: 12px; max-width: 100%; padding: 9px 10px 9px 18px; border: 1px solid #34345a; border-radius: 14px; background: var(--card2); box-shadow: 0 18px 50px rgba(0, 0, 0, .55); font-size: 13.5px; pointer-events: auto; }
        .el-bar .btn { flex-shrink: 0; }

        @media (max-width: 1360px) {
            .el-row { grid-template-columns: 18px minmax(0, 1fr) 62px 56px 56px 148px 170px; }
            .el-c-modules { display: none; }
        }
        @media (max-width: 1100px) {
            .el-head { display: none; }
            .el-row { grid-template-columns: 18px minmax(0, 1fr) auto; gap: 10px 14px; padding: 14px 16px; }
            .el-row:nth-child(2) { border-radius: 11px 11px 0 0; }
            .el-c-event { grid-area: 1 / 2; }
            .el-actions { grid-area: 1 / 3; }
            .el-meta { grid-area: 2 / 2 / auto / -1; display: flex; padding-left: 55px; flex-wrap: wrap; align-items: center; gap: 4px 14px; color: var(--muted); font-size: 12px; }
            .el-meta > div { display: flex; align-items: center; gap: 5px; padding: 0; font-size: inherit; }
            .el-c-num b { color: var(--text); }
            .el-unit { position: static; width: auto; height: auto; clip-path: none; }
            .el-pending, .el-ended { display: inline; margin: 0; }
        }
        @media (max-width: 900px) {
            .el-toolbar { flex-wrap: wrap; gap: 10px; }
            .el-search { flex: 1; width: auto; min-width: 0; }
            .el-select-ended { order: 1; margin: 0; }
            .el-filters { order: 2; width: 100%; }
            .el-filter { flex: 1; }
        }
        @media (max-width: 768px) {
            .el-float { left: 0; bottom: 14px; }
        }
        @media (max-width: 560px) {
            .el-filter { gap: 5px; padding: 0 6px; font-size: 12px; }
            .el-count { min-width: 0; padding: 1px 5px; font-size: 10px; }
            .el-row { padding: 14px 12px; gap: 10px; }
            .el-tile { display: none; }
            .el-meta { padding-left: 0; }
            .el-actions a.btn { display: none; }
            .el-row:not(.is-archived) .el-actions .btn { margin: 0; }
        }
    </style>
@endpush

@section('content')
    <livewire:admin.event-list />
@endsection

@push('scripts')
    <script>
        document.addEventListener('livewire:init', () => {
            Livewire.hook('morphed', () => window.lucide?.createIcons());
        });

        document.addEventListener('alpine:init', () => {
            Alpine.data('eventList', () => ({
                selected: [],
                busy: [],
                tab: null,
                toast: null,
                toastTimer: null,
                undoing: false,
                list: null,

                /** A row's own menu has another $root, so the list keeps its element. */
                init() {
                    this.list = this.$el;
                },
                rows() {
                    return [...this.list.querySelectorAll('[data-event]')];
                },
                toggleAll(on) {
                    this.selected = on ? this.rows().map(row => row.dataset.event) : [];
                },
                selectEnded() {
                    this.selected = this.rows().filter(row => 'ended' in row.dataset).map(row => row.dataset.event);
                },
                clear() {
                    this.selected = [];
                },
                show(tab) {
                    this.clear();
                    this.tab = tab;
                    this.$wire.setFilter(tab).finally(() => { this.tab = null; });
                },

                /** The rows fade at once, before the server answers. */
                move(action, ids) {
                    this.clear();
                    this.busy = ids;
                    this.$wire[action](ids).finally(() => { this.busy = []; });
                },

                /** Archiving takes an active event offline, so that asks first; anything else just happens and can be undone. */
                async archive(ids) {
                    ids = [...ids];
                    const rows = this.rows().filter(row => ids.includes(row.dataset.event));
                    const live = rows.filter(row => 'live' in row.dataset).length;

                    if (live > 0) {
                        const one = rows.length === 1;
                        const confirmed = await appConfirm(one ? `Archive “${rows[0].dataset.name}”?` : `Archive ${rows.length} events?`, {
                            message: (one ? 'This event is active. Its guest page and vidiwall go offline.' : `${live} of them ${live === 1 ? 'is' : 'are'} active. Their guest pages and vidiwalls go offline.`)
                                + ' Nothing is deleted, and you can restore at any time.',
                            confirmLabel: 'Archive',
                        });
                        if (!confirmed) return;
                    }

                    this.move('archive', ids);
                },
                restore(ids) {
                    this.move('restore', [...ids]);
                },

                notify(detail) {
                    clearTimeout(this.toastTimer);
                    this.toast = { ...detail, undo: this.undoing ? null : detail.undo };
                    this.undoing = false;
                    this.toastTimer = setTimeout(() => { this.toast = null; }, 8000);
                },
                undo() {
                    const { ids, undo } = this.toast;
                    this.toast = null;
                    this.undoing = true;
                    this.move(undo, ids);
                },
            }));

            Alpine.data('eventMenu', () => ({
                open: false,
                up: false,

                toggle() {
                    this.open = !this.open;
                    this.up = false;
                    if (this.open) {
                        this.$nextTick(() => {
                            this.up = this.$refs.menu.getBoundingClientRect().bottom > window.innerHeight - 8;
                        });
                    }
                },
                close() {
                    if (this.open) {
                        this.open = false;
                        this.$refs.button.focus();
                    }
                },
            }));
        });
    </script>
@endpush
