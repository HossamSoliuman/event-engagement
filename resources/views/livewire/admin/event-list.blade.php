<div class="el" x-data="eventList" x-bind:class="{ 'has-float': selected.length || toast }" x-on:event-list-changed.window="notify($event.detail)">
    <div class="el-toolbar">
        <div class="el-filters" role="group" aria-label="Events to show">
            @foreach ($filters as $key => $label)
                <button type="button" wire:key="filter-{{ $key }}" x-on:click="show('{{ $key }}')" x-bind:class="{ 'is-next': tab === '{{ $key }}', 'is-left': tab && tab !== '{{ $key }}' }"
                    class="el-filter {{ $activeFilter === $key ? 'active' : '' }}" aria-pressed="{{ $activeFilter === $key ? 'true' : 'false' }}">
                    {{ $label }}
                    @isset($counts[$key])
                        <span class="el-count">{{ $counts[$key] }}</span>
                    @endisset
                </button>
            @endforeach
        </div>
        @php $endedCount = $activeFilter === 'archived' ? 0 : $events->filter->hasEnded()->count(); @endphp
        @if ($endedCount > 0)
            <button type="button" class="btn btn-ghost el-select-ended" wire:key="select-ended" x-on:click="selectEnded()"><i data-lucide="list-checks" class="lucide-icon"></i> Select ended <span class="el-count">{{ $endedCount }}</span></button>
        @endif
        <div class="search-bar el-search">
            <input type="text" class="form-control" wire:model.live.debounce.250ms="search" x-on:input="clear()" x-on:keydown.escape="$wire.set('search', '')"
                placeholder="Search events" aria-label="Search events" autocomplete="off" spellcheck="false">
            @if ($search !== '')
                <button type="button" class="el-search-clear" wire:click="$set('search', '')" aria-label="Clear search"><i data-lucide="x" class="lucide-icon"></i></button>
            @endif
        </div>
    </div>

    @if ($events->isEmpty())
        <div class="card" wire:key="empty">
            <div class="empty-state">
                @if (trim($search) !== '')
                    <div class="empty-icon"><i data-lucide="search-x" class="lucide-icon"></i></div>
                    <h3>Nothing found for “{{ trim($search) }}”</h3>
                    <div class="el-empty-actions">
                        @if ($activeFilter !== 'archived' && $counts['archived'] > 0)
                            <button type="button" class="btn btn-primary" wire:click="setFilter('archived')">Show {{ $counts['archived'] }} in the archive</button>
                        @elseif ($activeFilter === 'archived' && $counts['all'] > 0)
                            <button type="button" class="btn btn-primary" wire:click="setFilter('all')">Show {{ $counts['all'] }} outside the archive</button>
                        @endif
                        <button type="button" class="btn btn-secondary" wire:click="$set('search', '')">Clear search</button>
                    </div>
                @elseif ($activeFilter === 'archived')
                    <div class="empty-icon"><i data-lucide="archive" class="lucide-icon"></i></div>
                    <h3>The archive is empty</h3>
                @else
                    <div class="empty-icon"><i data-lucide="calendar" class="lucide-icon"></i></div>
                    <h3>{{ $counts['archived'] > 0 ? 'All events are archived' : 'No events yet' }}</h3>
                    <div class="el-empty-actions">
                        <a href="{{ route('admin.events.create') }}" class="btn btn-primary">+ New Event</a>
                    </div>
                @endif
            </div>
        </div>
    @else
        <div class="card el-list" wire:key="list" wire:loading.delay.class="is-loading" wire:target="setFilter, search, archive, restore">
            <div class="el-row el-head">
                <label class="el-check">
                    <input type="checkbox" aria-label="Select all events" x-on:change="toggleAll($el.checked)"
                        x-effect="$el.checked = selected.length > 0 && selected.length === rows().length; $el.indeterminate = selected.length > 0 && selected.length < rows().length">
                </label>
                <span class="el-c-event">Event</span>
                <span class="el-c-modules">Modules</span>
                <span class="el-c-num">Photos</span>
                <span class="el-c-num">Entries</span>
                <span class="el-c-num">Votes</span>
                <span class="el-c-date">Date</span>
                <span></span>
            </div>

            @foreach ($events as $event)
                @php
                    $tile = preg_match('/^#[0-9a-f]{6}$/i', (string) $event->primary_color) ? $event->primary_color : '#FF3D00';
                    $initials = collect(preg_split('/[^\pL\pN]+/u', $event->name, -1, PREG_SPLIT_NO_EMPTY))->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
                @endphp
                <div class="el-row {{ $event->isArchived() ? 'is-archived' : '' }}" wire:key="event-{{ $event->id }}" role="group" aria-label="{{ $event->name }}"
                    data-event="{{ $event->id }}" data-name="{{ $event->name }}" @if ($event->isLive()) data-live @endif @if ($event->hasEnded()) data-ended @endif
                    x-bind:class="{ 'is-selected': selected.includes('{{ $event->id }}'), 'is-busy': busy.includes('{{ $event->id }}') }">
                    <label class="el-check">
                        <input type="checkbox" value="{{ $event->id }}" x-model="selected" aria-label="Select {{ $event->name }}">
                    </label>

                    <div class="el-c-event">
                        <span class="el-tile" style="--tile:{{ $tile }}" aria-hidden="true">{{ $initials ?: '?' }}</span>
                        <div class="el-title">
                            <div class="el-name">
                                <a href="{{ route('admin.events.show', $event) }}" title="{{ $event->name }}">{{ $event->name }}</a>
                                @unless ($event->isArchived())
                                    <span class="badge {{ $event->is_active ? 'badge-active' : 'badge-inactive' }}">{{ $event->is_active ? 'Active' : 'Inactive' }}</span>
                                @endunless
                            </div>
                            <div class="el-slug">/e/{{ $event->slug }}</div>
                        </div>
                    </div>

                    <div class="el-c-modules">
                        @foreach ($modules as $module => $info)
                            @if ($event->{'module_' . $module})
                                <span title="{{ $info['name'] }}"><i data-lucide="{{ $info['icon'] }}" class="lucide-icon"></i></span>
                            @endif
                        @endforeach
                    </div>

                    @php
                        $photos = $event->foto_uploads_count + $event->archived_foto_uploads_count;
                        $entries = $event->lottery_entries_count + $event->memberships_count;
                    @endphp
                    <div class="el-meta">
                        <div class="el-c-num {{ $photos ? '' : 'is-zero' }}">
                            <b>{{ number_format($photos) }}</b><span class="el-unit">photos</span>
                            @if ($event->pending_count > 0)
                                <a href="{{ route('admin.fotos.index', $event) }}" class="el-pending" title="{{ $event->pending_count }} waiting for approval">{{ $event->pending_count }} new</a>
                            @endif
                        </div>
                        <div class="el-c-num {{ $entries ? '' : 'is-zero' }}"><b>{{ number_format($entries) }}</b><span class="el-unit">entries</span></div>
                        <div class="el-c-num {{ $event->votes_count ? '' : 'is-zero' }}"><b>{{ number_format($event->votes_count) }}</b><span class="el-unit">votes</span></div>
                        <div class="el-c-date">
                            @if ($event->dateRange())
                                <span>{{ $event->dateRange() }}</span>
                                @if (! $event->isArchived() && $event->hasEnded())
                                    <span class="el-ended">Ended</span>
                                @endif
                            @else
                                <span class="text-muted">Created {{ $event->created_at->format('j M Y') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="el-actions" x-data="eventMenu" x-bind:class="{ 'is-open': open }" x-on:keydown.escape="close()" x-on:click.outside="open = false">
                        @if ($event->isArchived())
                            <button type="button" class="btn btn-secondary btn-sm" x-on:click="restore(['{{ $event->id }}'])"><i data-lucide="archive-restore" class="lucide-icon"></i> Restore</button>
                        @else
                            <a href="{{ route('admin.events.show', $event) }}" class="btn btn-secondary btn-sm">Manage</a>
                            <button type="button" class="el-icon-btn" title="Archive" aria-label="Archive {{ $event->name }}" x-on:click="archive(['{{ $event->id }}'])"><i data-lucide="archive" class="lucide-icon"></i></button>
                        @endif
                        <button type="button" class="el-icon-btn" x-ref="button" x-on:click="toggle()" title="More" aria-label="More for {{ $event->name }}" x-bind:aria-expanded="open"><i data-lucide="ellipsis-vertical" class="lucide-icon"></i></button>

                        <div class="el-menu" x-ref="menu" x-show="open" x-cloak x-on:click="open = false" x-transition.opacity.duration.120ms x-bind:class="{ 'is-up': up }">
                            @if ($event->isArchived())
                                <a href="{{ route('admin.events.show', $event) }}"><i data-lucide="layout-dashboard" class="lucide-icon"></i> Manage</a>
                            @else
                                <a href="{{ route('admin.events.edit', $event) }}"><i data-lucide="pencil" class="lucide-icon"></i> Edit</a>
                            @endif
                            <a href="{{ route('admin.fotos.index', $event) }}"><i data-lucide="camera" class="lucide-icon"></i> Foto Queue</a>
                            <a href="{{ route('admin.statistics.index', $event) }}"><i data-lucide="bar-chart-3" class="lucide-icon"></i> Statistics</a>
                            @if ($event->isLive())
                                <a href="{{ route('event.landing', $event->slug) }}" target="_blank"><i data-lucide="smartphone" class="lucide-icon"></i> Guest Page</a>
                                <a href="{{ route('vidiwall.show', $event->slug) }}" target="_blank"><i data-lucide="monitor-play" class="lucide-icon"></i> Vidiwall</a>
                            @endif
                            <form method="POST" action="{{ route('admin.events.duplicate', $event) }}">
                                @csrf
                                <button><i data-lucide="copy" class="lucide-icon"></i> Copy</button>
                            </form>
                            <form method="POST" action="{{ route('admin.events.destroy', $event) }}" class="el-menu-danger"
                                data-confirm="Delete “{{ $event->name }}”?" data-confirm-message="Its uploads, entries, votes and files are deleted too. This cannot be undone." data-confirm-button="Delete" data-confirm-danger>
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="show" value="{{ $activeFilter }}">
                                <button><i data-lucide="trash-2" class="lucide-icon"></i> Delete</button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <div class="el-float" wire:ignore>
        <div class="el-bar" x-show="selected.length" x-cloak x-transition.opacity.duration.150ms role="region" aria-label="Selected events">
            <span><b x-text="selected.length"></b> selected</span>
            <button type="button" class="btn btn-primary btn-sm" x-show="$wire.filter !== 'archived'" x-on:click="archive(selected)"><i data-lucide="archive" class="lucide-icon"></i> Archive</button>
            <button type="button" class="btn btn-primary btn-sm" x-show="$wire.filter === 'archived'" x-on:click="restore(selected)"><i data-lucide="archive-restore" class="lucide-icon"></i> Restore</button>
            <button type="button" class="el-icon-btn" x-on:click="clear()" aria-label="Clear selection" title="Clear selection"><i data-lucide="x" class="lucide-icon"></i></button>
        </div>
        <div class="el-bar" x-show="toast" x-cloak x-transition.opacity.duration.150ms role="status">
            <span class="truncate" x-text="toast?.message"></span>
            <button type="button" class="btn btn-secondary btn-sm" x-show="toast?.undo" x-on:click="undo()"><i data-lucide="undo-2" class="lucide-icon"></i> Undo</button>
        </div>
    </div>
</div>
