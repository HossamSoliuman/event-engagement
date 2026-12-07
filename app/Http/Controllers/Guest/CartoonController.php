<?php

namespace App\Http\Controllers\Guest;

use App\Http\Controllers\Controller;
use App\Http\Middleware\TrackPageView;
use App\Http\Requests\StoreCartoonRequest;
use App\Models\ActivityLog;
use App\Models\Cartoon;
use App\Models\CartoonRefusal;
use App\Models\Event;
use App\Notifications\CartoonUsageAlert;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The guest side of AI Cartoon: send a selfie, follow it while it is drawn,
 * then download or share it. A guest only ever sees the cartoons made with
 * their own browser (the visitor cookie).
 *
 * Every cartoon is a paid image call, so an upload passes these checks, all
 * invisible to a real guest, before anything is stored:
 * - bot checks: the hidden honeypot field is empty, and the signed upload pass
 *   from the loaded page matches this event and browser, isn't expired and
 *   wasn't used within seconds of the page loading,
 * - the server-wide and event caps (Event::cartoonClosedReason()),
 * - the guest's own allowance, one cartoon at a time, and not too many photos
 *   the safety filter refused, under a lock so parallel uploads can't slip by,
 * - the photo opens, isn't tiny and wasn't already used by another guest.
 */
class CartoonController extends Controller
{
    /** Reasons that close the upload form on the guest page; the others only turn one try away. */
    private const CLOSING_REASONS = ['paused', 'not_started', 'ended', 'daily_limit', 'spend_limit', 'event_limit', 'refused_photos', 'guest_limit'];

    /** Refusals that tell the admins a cap was hit. */
    private const ALERTING_REASONS = ['event_limit', 'daily_limit', 'spend_limit'];

    /** @var array<string, array{0: string, 1: string}> */
    private const MESSAGES = [
        'paused' => ['Cartoons are taking a short break. Please check back later.', 'Die Cartoons machen gerade eine kurze Pause. Schau später wieder vorbei.'],
        'not_started' => ['Cartoons open when the event starts. See you there!', 'Die Cartoons starten mit dem Event. Bis gleich!'],
        'ended' => ['Cartoons for this event are closed. Thanks for joining in!', 'Die Cartoons für dieses Event sind beendet. Danke fürs Mitmachen!'],
        'event_limit' => ['All cartoons for this event have been made. Thanks for joining in!', 'Alle Cartoons für dieses Event wurden bereits erstellt. Danke fürs Mitmachen!'],
        'guest_limit' => ["You've made all your cartoons. Enjoy them!", 'Du hast alle deine Cartoons erstellt. Viel Spaß damit!'],
        'refused_photos' => ["Your photos couldn't be turned into cartoons, so no more uploads are possible. Thanks for trying!", 'Aus deinen Fotos konnten keine Cartoons werden, daher sind keine weiteren Uploads möglich. Danke fürs Ausprobieren!'],
        'busy' => ['Your cartoon is still being drawn. Wait for it before sending another photo.', 'Dein Cartoon wird noch gezeichnet. Warte darauf, bevor du ein weiteres Foto sendest.'],
        'crowded' => ['Lots of cartoons are being drawn right now. Please try again in a few minutes.', 'Gerade werden sehr viele Cartoons gezeichnet. Bitte versuche es in ein paar Minuten noch einmal.'],
        'no_pass' => ['This page expired. Please reload it and try again.', 'Diese Seite ist abgelaufen. Bitte lade sie neu und versuche es noch einmal.'],
        'bad_photo' => ["This photo couldn't be opened. Please choose another one.", 'Dieses Foto lässt sich nicht öffnen. Bitte wähle ein anderes.'],
        'small_photo' => ['This photo is too small. Please take a selfie or choose a bigger photo.', 'Dieses Foto ist zu klein. Bitte mach ein Selfie oder wähle ein größeres Foto.'],
        'duplicate' => ['This photo has already been turned into a cartoon. Please use another photo.', 'Aus diesem Foto wurde schon ein Cartoon gemacht. Bitte nimm ein anderes Foto.'],
        'failed' => ['Upload failed. Please try again.', 'Hochladen fehlgeschlagen. Bitte versuche es erneut.'],
    ];

    /** Seconds the page and the status poll may reuse the event's closed check. */
    private const CLOSED_CHECK_SECONDS = 5;

    public function store(StoreCartoonRequest $request, string $slug): JsonResponse
    {
        $event = $this->event($slug);
        $visitorId = (string) $request->cookie(TrackPageView::COOKIE);

        if ($reason = $this->botReason($request, $event, $visitorId)) {
            return $this->refuse($request, $event, $visitorId, $reason);
        }

        try {
            return Cache::lock("cartoon-upload:{$event->id}:{$visitorId}", 30)
                ->block(10, fn () => $this->accept($request, $event, $visitorId));
        } catch (LockTimeoutException) {
            return $this->refuse($request, $event, $visitorId, 'busy');
        }
    }

    /**
     * Where the guest's cartoon is: in line (and how far back), being drawn,
     * done or failed.
     */
    public function status(Request $request, string $slug, int $cartoon): JsonResponse
    {
        $event = $this->event($slug);
        $visitorId = (string) $request->cookie(TrackPageView::COOKIE);
        $allowance = self::allowance($event, $visitorId);

        return response()->json([
            'cartoon' => $this->state($event, $this->guestCartoon($event, $visitorId, $cartoon)),
            'left' => $allowance['left'],
            'limit' => $allowance['limit'],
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
     * The signed pass the guest page sends back with an upload: which event
     * and browser it was loaded for, and when.
     */
    public static function uploadPass(Event $event, string $visitorId): string
    {
        return Crypt::encryptString(json_encode(['e' => $event->id, 'v' => $visitorId, 't' => time()]));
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
     * How many more cartoons the guest may make and, when none, why. Reasons
     * that pass by themselves (the hourly cap, a full queue) keep the form
     * open and only turn the one try away.
     *
     * @return array{left: int, limit: string|null}
     */
    public static function allowance(Event $event, ?string $visitorId): array
    {
        $closed = Cache::remember(
            "cartoon-closed:{$event->id}",
            self::CLOSED_CHECK_SECONDS,
            fn () => $event->cartoonClosedReason() ?? '',
        );

        if (in_array($closed, self::CLOSING_REASONS, true)) {
            return ['left' => 0, 'limit' => $closed];
        }

        $config = $event->cartoonConfig();
        $mine = fn () => $event->cartoons()->guest()->where('visitor_id', (string) $visitorId);

        if ($visitorId && $mine()->refused()->count() >= (int) config('cartoon.refused_limit')) {
            return ['left' => 0, 'limit' => 'refused_photos'];
        }

        $used = $visitorId ? $mine()->counted()->count() : 0;
        $eventLeft = $config['event_limit'] - $event->cartoons()->guest()->counted()->count();
        $left = max(0, min($config['per_guest_limit'] - $used, $eventLeft));

        return ['left' => $left, 'limit' => $left === 0 ? ($eventLeft <= 0 ? 'event_limit' : 'guest_limit') : null];
    }

    /**
     * The guest page's text for each reason that closes the upload form.
     *
     * @return array<string, array{0: string, 1: string}>
     */
    public static function closingMessages(): array
    {
        return array_map(
            fn (string $reason) => self::message($reason),
            array_combine(self::CLOSING_REASONS, self::CLOSING_REASONS),
        );
    }

    /**
     * The checks that need no database: the honeypot and the upload pass.
     */
    private function botReason(StoreCartoonRequest $request, Event $event, string $visitorId): ?string
    {
        if ($request->filled('contact_url')) {
            return 'honeypot';
        }

        $pass = $visitorId === '' ? null : $this->readPass((string) $request->input('pass'));

        if ($pass === null || (int) $pass['e'] !== $event->id || $pass['v'] !== $visitorId) {
            return 'no_pass';
        }

        $age = time() - (int) $pass['t'];

        return match (true) {
            $age > (int) config('cartoon.upload_pass_hours') * 3600 => 'no_pass',
            $age < (int) config('cartoon.min_seconds_on_page') => 'too_fast',
            default => null,
        };
    }

    /**
     * @return array{e: int, v: string, t: int}|null
     */
    private function readPass(string $pass): ?array
    {
        if ($pass === '') {
            return null;
        }

        try {
            $data = json_decode(Crypt::decryptString($pass), true);
        } catch (DecryptException) {
            return null;
        }

        return is_array($data) && isset($data['e'], $data['v'], $data['t']) ? $data : null;
    }

    /**
     * Runs under the guest's lock: the caps, the guest's allowance and the
     * photo checks, then stores the photo and puts it in line.
     */
    private function accept(StoreCartoonRequest $request, Event $event, string $visitorId): JsonResponse
    {
        $reason = $event->cartoonClosedReason() ?? $this->visitorReason($event, $visitorId);

        if ($reason !== null) {
            return $this->refuse($request, $event, $visitorId, $reason);
        }

        $photo = Cartoon::inspectPhoto($request->file('photo'));

        $reason = match (true) {
            $photo === null => 'bad_photo',
            min($photo['width'], $photo['height']) < (int) config('cartoon.min_photo_edge') => 'small_photo',
            $this->isDuplicate($event, $visitorId, $photo['hash']) => 'duplicate',
            default => null,
        };

        if ($reason !== null) {
            return $this->refuse($request, $event, $visitorId, $reason);
        }

        $cartoon = Cartoon::start($event, $request->file('photo'), [
            'visitor_id' => $visitorId,
            'uploader_session' => $request->cookie("eb_session_{$event->id}"),
            'photo_hash' => $photo['hash'],
        ]);

        ActivityLog::record('cartoon.uploaded', [], $event->id);
        Cache::forget("cartoon-closed:{$event->id}");
        CartoonUsageAlert::checkAfterUpload($event);

        $allowance = self::allowance($event, $visitorId);

        return response()->json([
            'success' => true,
            'cartoon' => $this->state($event, $cartoon),
            'left' => $allowance['left'],
            'limit' => $allowance['limit'],
        ]);
    }

    private function visitorReason(Event $event, string $visitorId): ?string
    {
        return match (true) {
            $this->guestCartoons($event, $visitorId)->refused()->count() >= (int) config('cartoon.refused_limit') => 'refused_photos',
            $this->guestCartoons($event, $visitorId)->counted()->count() >= $event->cartoonConfig()['per_guest_limit'] => 'guest_limit',
            $this->guestCartoons($event, $visitorId)->whereIn('status', [Cartoon::STATUS_PENDING, Cartoon::STATUS_PROCESSING])->exists() => 'busy',
            default => null,
        };
    }

    /**
     * Whether another guest already sent this photo (or one a few bits away,
     * like a re-saved copy). A guest may reuse their own photo for another
     * style within their allowance. Technical failures don't block a photo;
     * photos the safety filter refused do.
     */
    private function isDuplicate(Event $event, string $visitorId, string $hash): bool
    {
        $distance = (int) config('cartoon.duplicate_distance');

        return $event->cartoons()->guest()
            ->whereNotNull('photo_hash')
            ->where(fn ($query) => $query->whereNull('visitor_id')->orWhere('visitor_id', '!=', $visitorId))
            ->where(fn ($query) => $query->where('status', '!=', Cartoon::STATUS_FAILED)->orWhere('error', Cartoon::REFUSED_MESSAGE))
            ->pluck('photo_hash')
            ->contains(fn (string $used) => Cartoon::photoDistance($used, $hash) <= $distance);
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

    /**
     * Turns the upload away with a friendly message, notes why for the admin
     * and lets the admins know when a cap was hit.
     */
    private function refuse(Request $request, Event $event, string $visitorId, string $reason): JsonResponse
    {
        CartoonRefusal::record($event, $reason, $request, $visitorId);

        if (in_array($reason, self::ALERTING_REASONS, true)) {
            CartoonUsageAlert::notifyAdmins($event, $reason);
        }

        [$en, $de] = self::message($reason);

        return response()->json([
            'success' => false,
            'reason' => $reason,
            'closes' => in_array($reason, self::CLOSING_REASONS, true),
            'message_en' => $en,
            'message_de' => $de,
        ], 422);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private static function message(string $reason): array
    {
        $key = match ($reason) {
            'daily_limit', 'spend_limit' => 'paused',
            'hourly_limit', 'queue_full' => 'crowded',
            'too_fast', 'honeypot' => 'failed',
            default => $reason,
        };

        return self::MESSAGES[$key] ?? self::MESSAGES['failed'];
    }
}
