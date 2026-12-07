<?php

namespace App\Notifications;

use App\Models\Cartoon;
use App\Models\Event;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Tells the admins by email when paid cartoon usage nears or hits a cap:
 * an event at its alert share or full, the daily cap or the daily spend cap.
 * Each alert goes out once per event and cap (or once a day for the daily
 * ones), after the guest's response, and a mail failure never reaches guests.
 */
class CartoonUsageAlert extends Notification
{
    use Queueable;

    public const KINDS = ['event_near', 'event_limit', 'daily_limit', 'spend_limit'];

    public function __construct(public Event $event, public string $kind) {}

    /**
     * After an accepted upload: alerts when the event reached its alert share
     * or its cap, or the server reached its daily cap.
     */
    public static function checkAfterUpload(Event $event): void
    {
        $cap = $event->cartoonConfig()['event_limit'];
        $used = $event->cartoons()->guest()->counted()->count();

        if ($used >= $cap) {
            self::notifyAdmins($event, 'event_limit');
        } elseif ($used >= (int) ceil($cap * (float) config('cartoon.alert_share'))) {
            self::notifyAdmins($event, 'event_near');
        }

        if (Cartoon::dailyLimitReached()) {
            self::notifyAdmins($event, 'daily_limit');
        }
    }

    public static function notifyAdmins(Event $event, string $kind): void
    {
        $key = match ($kind) {
            'daily_limit', 'spend_limit' => "cartoon-alert:{$kind}:".now()->toDateString(),
            default => "cartoon-alert:{$kind}:{$event->id}:".$event->cartoonConfig()['event_limit'],
        };

        if (! in_array($kind, self::KINDS, true) || ! Cache::add($key, true, now()->addDays(60))) {
            return;
        }

        app()->terminating(function () use ($event, $kind): void {
            try {
                User::query()
                    ->whereIn('role', ['superadmin', 'admin'])
                    ->where('is_active', true)
                    ->get()
                    ->each(fn (User $admin) => $admin->notify(new self($event, $kind)));
            } catch (\Throwable $exception) {
                Log::warning("Cartoon usage alert ({$kind}) for event {$event->id} could not be sent", ['exception' => $exception]);
            }
        });
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $config = $this->event->cartoonConfig();
        $used = $this->event->cartoons()->guest()->counted()->count();
        $name = $this->event->name;

        [$subject, $line] = match ($this->kind) {
            'event_near' => [
                "AI Cartoon: {$name} has used {$used} of {$config['event_limit']} cartoons",
                "{$name} has used {$used} of its {$config['event_limit']} cartoons. Guests can't send more photos once the cap is reached.",
            ],
            'event_limit' => [
                "AI Cartoon: {$name} reached its cap",
                "{$name} has used all {$config['event_limit']} cartoons, so guests can't send more photos. Raise the cap in the cartoon settings to let guests continue.",
            ],
            'daily_limit' => [
                "AI Cartoon: today's cap of ".config('cartoon.daily_limit').' cartoons is reached',
                'All events together made '.Cartoon::madeToday().' cartoons today, so no event takes new photos until tomorrow. The daily cap is set on the server.',
            ],
            default => [
                "AI Cartoon: today's spend cap is reached",
                'Cartoons cost about $'.number_format((float) Cartoon::spentToday(), 2).' today, so no event takes new photos until tomorrow. The daily spend cap is set on the server.',
            ],
        };

        return (new MailMessage)
            ->subject($subject)
            ->line($line)
            ->action('Open AI Cartoon', route('admin.cartoon.index', $this->event));
    }
}
