<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    protected $table = 'activity_log';

    protected $fillable = ['event_id', 'user_id', 'action', 'subject_type', 'subject_id', 'meta', 'ip_address'];

    protected $casts = ['meta' => 'array'];

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<int, string>
     */
    public static function hiddenEmails(): array
    {
        return config('eventbomb.activity_hidden_emails', []);
    }

    public function scopeVisible(Builder $query): Builder
    {
        $hidden = static::hiddenEmails();

        if (empty($hidden)) {
            return $query;
        }

        return $query->whereDoesntHave('user', function (Builder $userQuery) use ($hidden): void {
            $userQuery->whereIn('email', $hidden);
        });
    }

    public static function record(string $action, array $meta = [], ?int $eventId = null): void
    {
        $user = auth()->user();

        if ($user !== null && in_array($user->email, static::hiddenEmails(), true)) {
            return;
        }

        static::create(['event_id' => $eventId ?? null, 'user_id' => $user?->id, 'action' => $action, 'meta' => $meta, 'ip_address' => request()->ip()]);
    }
}
