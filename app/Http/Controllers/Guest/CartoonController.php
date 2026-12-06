<?php

namespace App\Http\Controllers\Guest;

use App\Http\Controllers\Controller;
use App\Http\Middleware\TrackPageView;
use App\Http\Requests\StoreCartoonRequest;
use App\Models\ActivityLog;
use App\Models\Cartoon;
use App\Models\Event;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The guest side of AI Cartoon: send a selfie, follow it while it is drawn,
 * then download or share the result. A guest only ever sees the cartoons made
 * with their own browser (the visitor cookie).
 */
class CartoonController extends Controller
{
    private const VISITOR_COOKIE_MINUTES = 525600;

    public function store(StoreCartoonRequest $request, string $slug): JsonResponse
    {
        $event = $this->event($slug);
        $config = $event->cartoonConfig();
        $visitorId = $request->cookie(TrackPageView::COOKIE) ?: Str::random(32);

        if ($config['event_limit'] !== null && $event->cartoons()->guest()->counted()->count() >= $config['event_limit']) {
            return $this->refuse('event_limit');
        }

        if ($this->guestCartoons($event, $visitorId)->counted()->count() >= $config['per_guest_limit']) {
            return $this->refuse('guest_limit');
        }

        if ($this->guestCartoons($event, $visitorId)->whereIn('status', [Cartoon::STATUS_PENDING, Cartoon::STATUS_PROCESSING])->exists()) {
            return $this->refuse('busy');
        }

        $cartoon = Cartoon::start($event, $request->file('photo'), [
            'visitor_id' => $visitorId,
            'uploader_session' => $request->cookie("eb_session_{$event->id}"),
        ]);

        ActivityLog::record('cartoon.uploaded', [], $event->id);

        Cookie::queue(Cookie::make(TrackPageView::COOKIE, $visitorId, self::VISITOR_COOKIE_MINUTES));

        return response()->json([
            'success' => true,
            'cartoon' => $this->state($event, $cartoon),
            'left' => $this->cartoonsLeft($event, $visitorId),
            'limit' => $this->limitReason($event, $visitorId),
        ]);
    }

    /**
     * Where the guest's cartoon is: in line (and how far back), being drawn,
     * done or failed.
     */
    public function status(Request $request, string $slug, int $cartoon): JsonResponse
    {
        $event = $this->event($slug);
        $visitorId = (string) $request->cookie(TrackPageView::COOKIE);

        return response()->json([
            'cartoon' => $this->state($event, $this->guestCartoon($event, $visitorId, $cartoon)),
            'left' => $this->cartoonsLeft($event, $visitorId),
            'limit' => $this->limitReason($event, $visitorId),
        ]);
    }

    public function download(Request $request, string $slug, int $cartoon): StreamedResponse
    {
        $event = $this->event($slug);
        $found = $this->guestCartoon($event, (string) $request->cookie(TrackPageView::COOKIE), $cartoon);
        $path = $found->framed_path ?: $found->raw_path;

        abort_unless($found->isDone() && $path && Storage::disk('media')->exists($path), 404);

        return Storage::disk('media')->download($path, $found->downloadName());
    }

    /**
     * What the guest page shows for one cartoon. Messages come in both
     * languages because the page switches language without reloading.
     *
     * @return array<string, mixed>
     */
    public static function state(Event $event, Cartoon $cartoon): array
    {
        $refused = $cartoon->error === Cartoon::REFUSED_MESSAGE;

        return [
            'id' => $cartoon->id,
            'status' => $cartoon->isWaiting() ? 'waiting' : $cartoon->status,
            'drawing' => $cartoon->isProcessing(),
            'ahead' => $cartoon->positionInLine(),
            'image_url' => $cartoon->isDone() ? $cartoon->framed_url : null,
            'thumbnail_url' => $cartoon->isDone() ? $cartoon->thumbnail_url : null,
            'download_url' => $cartoon->isDone() ? route('cartoon.guest.download', [$event->slug, $cartoon->id]) : null,
            'status_url' => route('cartoon.guest.status', [$event->slug, $cartoon->id]),
            'error_en' => $cartoon->isFailed()
                ? ($refused ? Cartoon::REFUSED_MESSAGE : 'Something went wrong while drawing your cartoon. Please try again.')
                : null,
            'error_de' => $cartoon->isFailed()
                ? ($refused ? 'Aus diesem Foto konnte kein Cartoon werden. Bitte versuche ein anderes Foto.' : 'Beim Zeichnen deines Cartoons ist etwas schiefgelaufen. Bitte versuche es noch einmal.')
                : null,
        ];
    }

    /**
     * The guest's cartoons for this event, newest first, for "My cartoons".
     *
     * @return list<array<string, mixed>>
     */
    public static function mine(Event $event, ?string $visitorId): array
    {
        if (! $visitorId) {
            return [];
        }

        return $event->cartoons()->guest()
            ->where('visitor_id', $visitorId)
            ->where('status', '!=', Cartoon::STATUS_FAILED)
            ->latest('id')
            ->limit(50)
            ->get()
            ->map(fn (Cartoon $cartoon) => self::state($event, $cartoon))
            ->all();
    }

    /**
     * How many more cartoons the guest may make, within their own allowance
     * and what is left of the event's.
     */
    public static function cartoonsLeft(Event $event, ?string $visitorId): int
    {
        $config = $event->cartoonConfig();
        $used = $visitorId ? $event->cartoons()->guest()->counted()->where('visitor_id', $visitorId)->count() : 0;
        $left = max(0, $config['per_guest_limit'] - $used);

        if ($config['event_limit'] !== null) {
            $left = min($left, max(0, $config['event_limit'] - $event->cartoons()->guest()->counted()->count()));
        }

        return $left;
    }

    /**
     * Why the guest can't make another cartoon: the event's cap is reached
     * ("event_limit") or their own allowance is used up ("guest_limit").
     */
    public static function limitReason(Event $event, ?string $visitorId): ?string
    {
        $config = $event->cartoonConfig();

        if ($config['event_limit'] !== null && $event->cartoons()->guest()->counted()->count() >= $config['event_limit']) {
            return 'event_limit';
        }

        $used = $visitorId ? $event->cartoons()->guest()->counted()->where('visitor_id', $visitorId)->count() : 0;

        return $used >= $config['per_guest_limit'] ? 'guest_limit' : null;
    }

    private function event(string $slug): Event
    {
        return Event::where('slug', $slug)->where('is_active', true)->where('module_cartoon', true)->firstOrFail();
    }

    /**
     * @return HasMany<Cartoon>
     */
    private function guestCartoons(Event $event, string $visitorId)
    {
        return $event->cartoons()->guest()->where('visitor_id', $visitorId);
    }

    private function guestCartoon(Event $event, string $visitorId, int $id): Cartoon
    {
        abort_if($visitorId === '', 404);

        return $this->guestCartoons($event, $visitorId)->findOrFail($id);
    }

    private function refuse(string $reason): JsonResponse
    {
        [$en, $de] = match ($reason) {
            'event_limit' => ['All cartoons for this event have been made. Thanks for joining in!', 'Alle Cartoons für dieses Event wurden bereits erstellt. Danke fürs Mitmachen!'],
            'guest_limit' => ["You've made all your cartoons. Enjoy them!", 'Du hast alle deine Cartoons erstellt. Viel Spaß damit!'],
            default => ['Your cartoon is still being drawn. Wait for it before sending another photo.', 'Dein Cartoon wird noch gezeichnet. Warte darauf, bevor du ein weiteres Foto sendest.'],
        };

        return response()->json(['success' => false, 'reason' => $reason, 'message_en' => $en, 'message_de' => $de], 422);
    }
}
