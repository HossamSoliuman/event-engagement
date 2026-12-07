<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReorderCartoonSponsorsRequest;
use App\Http\Requests\StoreCartoonSponsorRequest;
use App\Http\Requests\StoreCartoonTestRequest;
use App\Http\Requests\UpdateCartoonSettingsRequest;
use App\Http\Requests\UpdateCartoonSponsorRequest;
use App\Models\ActivityLog;
use App\Models\Cartoon;
use App\Models\CartoonSponsor;
use App\Models\Event;
use App\Traits\FramesCartoons;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The AI Cartoon console: the event's cartoon settings, its sponsors and how
 * their logos are used, paid test runs and the gallery of guest cartoons.
 */
class CartoonController extends Controller
{
    use FramesCartoons;

    /** Gallery filters and the statuses each one shows. */
    public const GALLERY_FILTERS = [
        'all' => null,
        'done' => [Cartoon::STATUS_DONE],
        'waiting' => [Cartoon::STATUS_PENDING, Cartoon::STATUS_PROCESSING],
        'failed' => [Cartoon::STATUS_FAILED],
    ];

    private const GALLERY_PAGE_SIZE = 24;

    private const TESTS_SHOWN = 6;

    public function index(Request $request, Event $event): View
    {
        $filter = array_key_exists($request->query('status'), self::GALLERY_FILTERS) ? $request->query('status') : 'all';

        $gallery = $event->cartoons()->guest()
            ->with(['mainSponsor', 'coSponsor'])
            ->when(self::GALLERY_FILTERS[$filter], fn ($query, array $statuses) => $query->whereIn('status', $statuses))
            ->latest('id')
            ->paginate(self::GALLERY_PAGE_SIZE)
            ->withQueryString()
            ->fragment('ct-gallery');

        return view($this->indexView(), [
            'event' => $event,
            'config' => $event->cartoonConfig(),
            'sponsors' => $event->cartoonSponsors()->ordered()->get(),
            'tests' => $event->cartoons()->test()->with(['mainSponsor', 'coSponsor'])->latest('id')->limit(self::TESTS_SHOWN)->get(),
            'gallery' => $gallery,
            'galleryFilter' => $filter,
            'statusCounts' => $this->statusCounts($event),
            'sponsorCounts' => $this->sponsorCounts($event),
            'spend' => $this->spend($event),
            'usage' => $this->usage($event),
            'hasApiKey' => filled(config('services.openai.key')),
            'cartoonActions' => $this->cartoonActions(),
            'routePrefix' => $this->routePrefix(),
        ]);
    }

    public function updateSettings(UpdateCartoonSettingsRequest $request, Event $event): RedirectResponse
    {
        $event->update(['cartoon_config' => $request->settings()]);

        ActivityLog::record('cartoon.settings_updated', [], $event->id);

        return back()->with('success', 'Cartoon settings saved.')->withFragment('ct-settings');
    }

    public function storeSponsor(StoreCartoonSponsorRequest $request, Event $event): RedirectResponse
    {
        $logo = $request->file('logo');

        $sponsor = $event->cartoonSponsors()->create([
            ...$request->sponsorAttributes(),
            'logo_path' => $logo->store("cartoons/sponsors/event-{$event->id}", 'media'),
            'sort_order' => (int) $event->cartoonSponsors()->max('sort_order') + 1,
        ]);

        $processed = $this->processSponsorLogo($sponsor, $logo->getRealPath());

        ActivityLog::record('cartoon.sponsor_added', ['name' => $sponsor->name], $event->id);

        return $this->backToSponsors($sponsor, $processed ? "{$sponsor->name} added." : null);
    }

    public function updateSponsor(UpdateCartoonSponsorRequest $request, Event $event, CartoonSponsor $cartoonSponsor): RedirectResponse
    {
        $previousLogo = $cartoonSponsor->logo_path;
        $logo = $request->file('logo');

        $cartoonSponsor->update([
            ...$request->sponsorAttributes(),
            ...($logo ? ['logo_path' => $logo->store("cartoons/sponsors/event-{$event->id}", 'media')] : []),
        ]);

        $processed = true;

        if ($logo || ! $cartoonSponsor->brand_color || ! $cartoonSponsor->processed_logo_path) {
            $processed = $this->processSponsorLogo($cartoonSponsor, $logo?->getRealPath());
        }

        if ($logo && $previousLogo !== $cartoonSponsor->logo_path) {
            Storage::disk('media')->delete($previousLogo);
        }

        return $this->backToSponsors($cartoonSponsor, $processed ? "{$cartoonSponsor->name} saved." : null);
    }

    /**
     * Switches a sponsor on or off without deleting it.
     */
    public function toggleSponsor(Event $event, CartoonSponsor $cartoonSponsor): RedirectResponse
    {
        $cartoonSponsor->update(['is_active' => ! $cartoonSponsor->is_active]);

        return $this->backToSponsors($cartoonSponsor, $cartoonSponsor->name.($cartoonSponsor->is_active ? ' is active again.' : ' is paused.'));
    }

    /**
     * Saves the order the admin dragged the sponsors into.
     */
    public function reorderSponsors(ReorderCartoonSponsorsRequest $request, Event $event): JsonResponse
    {
        $orders = $event->cartoonSponsors()->pluck('sort_order', 'id');

        foreach ($request->orderedIds() as $index => $id) {
            if ((int) $orders->get($id) !== $index + 1) {
                CartoonSponsor::query()->whereKey($id)->update(['sort_order' => $index + 1]);
            }
        }

        return response()->json(['success' => true]);
    }

    public function destroySponsor(Event $event, CartoonSponsor $cartoonSponsor): RedirectResponse
    {
        $cartoonSponsor->delete();

        ActivityLog::record('cartoon.sponsor_removed', ['name' => $cartoonSponsor->name], $event->id);

        return back()->with('success', "{$cartoonSponsor->name} removed.")->withFragment('ct-sponsors');
    }

    /**
     * One paid test run from a sample photo, with the sponsor, placement,
     * style and scene fixed or left on automatic. Tests stay out of the gallery.
     */
    public function storeTest(StoreCartoonTestRequest $request, Event $event): RedirectResponse
    {
        $blocked = match (true) {
            (bool) config('cartoon.paused') => 'Cartoons are paused on this server, so no test can run.',
            Cartoon::dailyLimitReached() => "Today's cartoon cap is reached, so no more tests can run today.",
            Cartoon::dailySpendLimitReached() => "Today's spend cap is reached, so no more tests can run today.",
            default => null,
        };

        if ($blocked !== null) {
            return back()->with('error', $blocked)->withFragment('ct-test');
        }

        Cartoon::start($event, $request->file('photo'), ['is_test' => true], $request->choice());

        ActivityLog::record('cartoon.test_started', [], $event->id);

        return back()->with('success', 'Test cartoon is in line. It appears below when it is ready.')->withFragment('ct-test');
    }

    /**
     * The current state of the cartoons a page is showing, for its polling.
     */
    public function status(Request $request, Event $event): JsonResponse
    {
        $ids = array_slice(array_map('intval', (array) $request->query('ids', [])), 0, 100);

        $cartoons = $event->cartoons()->with(['mainSponsor', 'coSponsor'])->whereIn('id', $ids)->get();

        return response()->json([
            'cartoons' => $cartoons->map(fn (Cartoon $cartoon) => $this->cardState($event, $cartoon))->values(),
            'counts' => $this->statusCounts($event),
        ]);
    }

    public function retry(Event $event, Cartoon $cartoon): RedirectResponse
    {
        if (! $cartoon->isFailed()) {
            return back()->with('error', 'Only failed cartoons can be tried again.');
        }

        if (! $cartoon->photo_path) {
            return back()->with('error', 'The photo of this cartoon was already deleted after the event.');
        }

        $cartoon->retry();

        return back()->with('success', 'Cartoon is back in line.')->withFragment($this->cardAnchor($cartoon));
    }

    /**
     * Applies the current frame settings to a finished cartoon, from its kept
     * AI image, without a new AI call.
     */
    public function reframe(Event $event, Cartoon $cartoon): RedirectResponse
    {
        if (! $cartoon->isDone() || ! $cartoon->raw_path) {
            return back()->with('error', 'Only finished cartoons can be framed again.');
        }

        try {
            $this->frameCartoon($cartoon);
            $cartoon->forceFill(['error' => null])->save();
            $cartoon->refreshFotoQueueCopy();
        } catch (\Throwable $exception) {
            Log::warning("Cartoon {$cartoon->id} re-frame failed", ['exception' => $exception]);

            return back()->with('error', 'The frame could not be applied: '.$exception->getMessage());
        }

        return back()->with('success', 'Frame applied again.')->withFragment($this->cardAnchor($cartoon));
    }

    public function download(Event $event, Cartoon $cartoon): StreamedResponse
    {
        $path = $cartoon->framed_path ?: $cartoon->raw_path;

        abort_unless($cartoon->isDone() && $path && Storage::disk('media')->exists($path), 404);

        return Storage::disk('media')->download($path, $cartoon->downloadName());
    }

    public function destroy(Event $event, Cartoon $cartoon): RedirectResponse
    {
        $cartoon->delete();

        return back()->with('success', 'Cartoon deleted.')->withFragment($cartoon->is_test ? 'ct-test' : 'ct-gallery');
    }

    protected function indexView(): string
    {
        return 'admin.cartoon.index';
    }

    protected function routePrefix(): string
    {
        return 'admin.';
    }

    /**
     * The buttons a cartoon card offers on this console.
     *
     * @return list<string>
     */
    protected function cartoonActions(): array
    {
        return ['download', 'retry', 'reframe', 'delete'];
    }

    /**
     * A cartoon's status and freshly rendered card, for the page's polling.
     *
     * @return array{id: int, status: string, html: string}
     */
    protected function cardState(Event $event, Cartoon $cartoon): array
    {
        return [
            'id' => $cartoon->id,
            'status' => $cartoon->status,
            'html' => view('admin.cartoon._card', [
                'event' => $event,
                'cartoon' => $cartoon,
                'actions' => $this->cartoonActions(),
                'routePrefix' => $this->routePrefix(),
            ])->render(),
        ];
    }

    /**
     * Guest cartoons per status, for the gallery filters. One query.
     *
     * @return array{all: int, done: int, waiting: int, failed: int}
     */
    protected function statusCounts(Event $event): array
    {
        $totals = $event->cartoons()->guest()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->toBase()
            ->pluck('total', 'status')
            ->map(fn (mixed $total) => (int) $total);

        return [
            'all' => $totals->sum(),
            'done' => $totals->get(Cartoon::STATUS_DONE, 0),
            'waiting' => $totals->get(Cartoon::STATUS_PENDING, 0) + $totals->get(Cartoon::STATUS_PROCESSING, 0),
            'failed' => $totals->get(Cartoon::STATUS_FAILED, 0),
        ];
    }

    /**
     * Finished guest cartoons per sponsor, as main sponsor and as co-sponsor.
     *
     * @return array<int, array{main: int, co: int}>
     */
    protected function sponsorCounts(Event $event): array
    {
        $finished = $event->cartoons()->guest()->where('status', Cartoon::STATUS_DONE);

        $main = (clone $finished)->whereNotNull('main_sponsor_id')->selectRaw('main_sponsor_id as sponsor_id, COUNT(*) as total')->groupBy('main_sponsor_id')->toBase()->pluck('total', 'sponsor_id');
        $co = (clone $finished)->whereNotNull('co_sponsor_id')->selectRaw('co_sponsor_id as sponsor_id, COUNT(*) as total')->groupBy('co_sponsor_id')->toBase()->pluck('total', 'sponsor_id');

        return $main->keys()->merge($co->keys())->unique()->mapWithKeys(fn (mixed $id) => [
            (int) $id => ['main' => (int) $main->get($id, 0), 'co' => (int) $co->get($id, 0)],
        ])->all();
    }

    /**
     * What the event's cartoons cost in image tokens, guests and tests apart,
     * with a dollar estimate when a token price is configured.
     *
     * @return array{guest_tokens: int, test_tokens: int, images: int, cost: float|null}
     */
    protected function spend(Event $event): array
    {
        $totals = $event->cartoons()
            ->whereNotNull('output_tokens')
            ->selectRaw('is_test, COUNT(*) as images, COALESCE(SUM(output_tokens), 0) as tokens')
            ->groupBy('is_test')
            ->toBase()
            ->get()
            ->keyBy(fn (object $row) => (int) $row->is_test);

        $guestTokens = (int) ($totals->get(0)->tokens ?? 0);
        $testTokens = (int) ($totals->get(1)->tokens ?? 0);
        $price = config('cartoon.output_token_price');

        return [
            'guest_tokens' => $guestTokens,
            'test_tokens' => $testTokens,
            'images' => (int) $totals->sum('images'),
            'cost' => is_numeric($price) ? round(($guestTokens + $testTokens) / 1_000_000 * (float) $price, 2) : null,
        ];
    }

    /**
     * How much of each cap is used, today's estimated spend and today's
     * refused uploads by reason, for the usage panel.
     *
     * @return array{closed: string|null, event_used: int, event_cap: int, hour_used: int, hour_cap: int, waiting: int, queue_cap: int, today_used: int, today_cap: int, spent_today: float|null, spend_cap: float|null, refusals: array<string, int>}
     */
    protected function usage(Event $event): array
    {
        $config = $event->cartoonConfig();
        $spendCap = config('cartoon.daily_spend_limit');

        return [
            'closed' => $event->cartoonClosedReason(),
            'event_used' => $event->cartoons()->guest()->counted()->count(),
            'event_cap' => $config['event_limit'],
            'hour_used' => $event->cartoons()->guest()->counted()->where('created_at', '>=', now()->subHour())->count(),
            'hour_cap' => $config['hourly_limit'],
            'waiting' => $event->cartoons()->guest()->whereIn('status', [Cartoon::STATUS_PENDING, Cartoon::STATUS_PROCESSING])->count(),
            'queue_cap' => (int) config('cartoon.queue_limit'),
            'today_used' => Cartoon::madeToday(),
            'today_cap' => (int) config('cartoon.daily_limit'),
            'spent_today' => Cartoon::spentToday(),
            'spend_cap' => is_numeric($spendCap) ? (float) $spendCap : null,
            'refusals' => $event->cartoonRefusals()->today()
                ->selectRaw('reason, COUNT(*) as total')
                ->groupBy('reason')
                ->orderByDesc('total')
                ->toBase()
                ->pluck('total', 'reason')
                ->map(fn (mixed $total) => (int) $total)
                ->all(),
        ];
    }

    private function processSponsorLogo(CartoonSponsor $sponsor, ?string $localPath): bool
    {
        try {
            $sponsor->processLogo($localPath);

            return true;
        } catch (\Throwable $exception) {
            Log::warning("Cartoon sponsor {$sponsor->id} logo processing failed", ['exception' => $exception]);

            return false;
        }
    }

    private function backToSponsors(CartoonSponsor $sponsor, ?string $message): RedirectResponse
    {
        $response = back()->withFragment('ct-sponsor-'.$sponsor->id);

        return $message
            ? $response->with('success', $message)
            : $response->with('error', 'The sponsor was saved, but its logo could not be read. Upload it again as PNG or JPG.');
    }

    private function cardAnchor(Cartoon $cartoon): string
    {
        return 'ct-cartoon-'.$cartoon->id;
    }
}
