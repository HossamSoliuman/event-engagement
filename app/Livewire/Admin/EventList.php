<?php

namespace App\Livewire\Admin;

use App\Models\Event;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * The admin event list: the newest 10 or 30 events, all of them, or the archive.
 */
class EventList extends Component
{
    /** @var array<string, string> */
    public const FILTERS = [
        'last10' => 'Last 10',
        'last30' => 'Last 30',
        'all' => 'All',
        'archived' => 'Archived',
    ];

    /** @var array<string, int> */
    private const LIMITS = ['last10' => 10, 'last30' => 30];

    /** @var array<string, string> */
    private const MODULE_NAMES = [
        'fotobomb' => 'Foto Bomb',
        'voting' => 'Athlete Vote',
        'lottery' => 'Lottery',
        'membership' => 'Membership',
        'quiz' => 'Quiz to Win',
        'fanclash' => 'Fan Clash',
        'survey' => 'Fan Survey',
        'cartoon' => 'AI Cartoon',
    ];

    #[Url(as: 'show', except: 'last10')]
    public string $filter = 'last10';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    /**
     * Livewire requests skip the route's admin middleware, so every request is checked here.
     */
    public function boot(): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);
    }

    public function setFilter(string $filter): void
    {
        $this->filter = $filter;

        if (isset(self::LIMITS[$filter])) {
            $this->search = '';
        }
    }

    /**
     * @param  array<int, int|string>  $ids
     */
    public function archive(array $ids): void
    {
        $events = Event::query()->current()->whereKey($ids)->get();
        DB::transaction(fn () => $events->each(fn (Event $event) => $event->archive()));

        $this->announce($events, 'archived', 'restore');
    }

    /**
     * @param  array<int, int|string>  $ids
     */
    public function restore(array $ids): void
    {
        $events = Event::query()->archived()->whereKey($ids)->get();
        DB::transaction(fn () => $events->each(fn (Event $event) => $event->unarchive()));

        $this->announce($events, 'restored', 'archive');
    }

    public function render(): View
    {
        $filter = $this->activeFilter();

        return view('livewire.admin.event-list', [
            'events' => $this->events($filter),
            'activeFilter' => $filter,
            'filters' => self::FILTERS,
            'counts' => [
                'all' => $this->matching(false)->count(),
                'archived' => $this->matching(true)->count(),
            ],
            'modules' => collect(Event::landingModules())
                ->map(fn (string $icon, string $module): array => ['icon' => $icon, 'name' => self::MODULE_NAMES[$module] ?? ucfirst($module)])
                ->all(),
        ]);
    }

    /**
     * A search looks through every current event, not only the newest ones.
     */
    private function activeFilter(): string
    {
        $filter = isset(self::FILTERS[$this->filter]) ? $this->filter : 'last10';

        return $this->term() !== '' && isset(self::LIMITS[$filter]) ? 'all' : $filter;
    }

    /**
     * @return Collection<int, Event>
     */
    private function events(string $filter): Collection
    {
        return $this->matching($filter === 'archived')
            ->select(['id', 'name', 'slug', 'primary_color', 'is_active', 'archived_at', 'starts_at', 'ends_at', 'created_at'])
            ->addSelect(array_map(fn (string $module): string => "module_{$module}", array_keys(Event::landingModules())))
            ->withCount([
                'fotoUploads',
                'archivedFotoUploads',
                'lotteryEntries',
                'memberships',
                'votes',
                'fotoUploads as pending_count' => fn (Builder $query) => $query->where('status', 'pending'),
            ])
            ->latest()
            ->latest('id')
            ->when(self::LIMITS[$filter] ?? null, fn (Builder $query, int $limit) => $query->limit($limit))
            ->get();
    }

    private function matching(bool $archived): Builder
    {
        return Event::query()
            ->when($archived, fn (Builder $query) => $query->archived(), fn (Builder $query) => $query->current())
            ->when($this->term(), fn (Builder $query, string $term) => $query->where(fn (Builder $query) => $query
                ->where('name', 'like', "%{$term}%")
                ->orWhere('slug', 'like', "%{$term}%")));
    }

    private function term(): string
    {
        return trim($this->search);
    }

    /**
     * Shows a message with an Undo button.
     *
     * @param  Collection<int, Event>  $events
     */
    private function announce(Collection $events, string $done, string $undo): void
    {
        if ($events->isEmpty()) {
            return;
        }

        $subject = $events->count() === 1 ? '“'.$events->first()->name.'”' : $events->count().' events';

        $this->dispatch('event-list-changed', message: "{$subject} {$done}", ids: $events->modelKeys(), undo: $undo);
    }
}
