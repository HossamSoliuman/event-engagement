<?php

namespace App\Models;

use App\Http\Middleware\TrackPageView;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * One cartoon upload the app turned away, with why, for the admin's review.
 * Keeps a keyed hash of the IP address, never the address itself.
 */
class CartoonRefusal extends Model
{
    public const UPDATED_AT = null;

    /** What each reason means, for the admin page. */
    public const REASONS = [
        'paused' => 'Paused',
        'not_started' => 'Before the event',
        'ended' => 'After the event',
        'daily_limit' => 'Daily cap',
        'spend_limit' => 'Daily spend cap',
        'event_limit' => 'Event cap',
        'hourly_limit' => 'Hourly cap',
        'queue_full' => 'Queue full',
        'guest_limit' => 'Guest allowance used',
        'busy' => 'Cartoon still drawing',
        'refused_photos' => 'Too many refused photos',
        'throttled' => 'Too many tries',
        'no_pass' => 'Page not loaded or expired',
        'too_fast' => 'Sent too fast',
        'honeypot' => 'Bot field filled',
        'bad_photo' => 'Unreadable photo',
        'small_photo' => 'Photo too small',
        'duplicate' => 'Same photo again',
    ];

    protected $fillable = ['event_id', 'reason', 'visitor_id', 'ip_hash'];

    public static function record(Event $event, string $reason, Request $request, ?string $visitorId = null): void
    {
        static::create([
            'event_id' => $event->id,
            'reason' => $reason,
            'visitor_id' => self::visitor($visitorId),
            'ip_hash' => self::hashIp($request->ip()),
        ]);
    }

    /**
     * A throttled upload, kept once a minute per network so a flood of
     * requests doesn't turn into a flood of rows.
     */
    public static function recordThrottled(Request $request): void
    {
        $event = Event::where('slug', $request->route('slug'))->first();
        $ipHash = self::hashIp($request->ip());

        if (! $event || ! Cache::add("cartoon-throttled:{$event->id}:{$ipHash}", true, 60)) {
            return;
        }

        static::create([
            'event_id' => $event->id,
            'reason' => 'throttled',
            'visitor_id' => self::visitor($request->cookie(TrackPageView::COOKIE)),
            'ip_hash' => $ipHash,
        ]);
    }

    private static function visitor(mixed $visitorId): ?string
    {
        return is_string($visitorId) && $visitorId !== '' ? substr($visitorId, 0, 32) : null;
    }

    public static function hashIp(?string $ip): ?string
    {
        return $ip ? hash_hmac('sha256', $ip, (string) config('app.key')) : null;
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function scopeToday(Builder $query): Builder
    {
        return $query->where('created_at', '>=', now()->startOfDay());
    }

    public function reasonName(): string
    {
        return self::REASONS[$this->reason] ?? $this->reason;
    }
}
