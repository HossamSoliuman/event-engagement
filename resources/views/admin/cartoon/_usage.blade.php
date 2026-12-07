@php
    $usageHours = rtrim(rtrim(number_format(config('cartoon.window_margin') / 60, 1), '0'), '.');
    $usageClosedText = match ($usage['closed']) {
        'paused' => "Cartoons are paused on this server, so guests can't send photos.",
        'not_started' => "The event hasn't started yet. Guests can send photos from {$usageHours} hours before it starts.",
        'ended' => "The event ended more than {$usageHours} hours ago, so guests can't send photos. Move its end time on the event page to reopen cartoons.",
        'daily_limit' => "Today's cap of " . number_format($usage['today_cap']) . ' cartoons across all events is reached. Guests can send photos again tomorrow.',
        'spend_limit' => "Today's spend cap is reached. Guests can send photos again tomorrow.",
        'event_limit' => 'All ' . number_format($usage['event_cap']) . ' cartoons of this event are used. Raise the event cap under Settings to let guests continue.',
        'hourly_limit' => "This hour's cap of " . number_format($usage['hour_cap']) . ' cartoons is reached. New photos are taken again as the hour rolls on.',
        'queue_full' => number_format($usage['waiting']) . ' cartoons are waiting, so new photos are turned away until the line gets shorter.',
        default => null,
    };
    $usageNear = $usageClosedText === null && $usage['event_used'] >= ceil($usage['event_cap'] * (float) config('cartoon.alert_share'));
    $usageMoney = fn (float $amount) => '$' . number_format($amount, 2);

    $usageMeters = [
        ['users', 'Event', $usage['event_used'], $usage['event_cap'], false],
        ['clock', 'This hour', $usage['hour_used'], $usage['hour_cap'], false],
        ['hourglass', 'Waiting', $usage['waiting'], $usage['queue_cap'], false],
    ];
    if ($usage['today_cap'] > 0) {
        $usageMeters[] = ['calendar-days', 'Today, all events', $usage['today_used'], $usage['today_cap'], false];
    }
    if ($usage['spend_cap'] !== null && $usage['spent_today'] !== null) {
        $usageMeters[] = ['coins', 'Spend today', $usage['spent_today'], $usage['spend_cap'], true];
    }
@endphp

@if ($usageClosedText)
    <div class="alert alert-error mb-3">
        <i data-lucide="octagon-pause" class="lucide-icon"></i>
        {{ $usageClosedText }}
    </div>
@elseif ($usageNear)
    <div class="alert alert-info mb-3">
        <i data-lucide="gauge" class="lucide-icon"></i>
        {{ number_format($usage['event_used']) }} of {{ number_format($usage['event_cap']) }} cartoons used for this event.
    </div>
@endif

<div class="card ct-usage">
    <div class="card-header"><h3><i data-lucide="gauge" class="lucide-icon"></i> Usage</h3></div>
    <div class="card-body">
        <div class="ct-meters">
            @foreach ($usageMeters as [$meterIcon, $meterLabel, $meterUsed, $meterCap, $meterIsMoney])
                @php
                    $meterShare = $meterCap > 0 ? min(1, $meterUsed / $meterCap) : 0;
                    $meterState = $meterShare >= 1 ? 'is-full' : ($meterShare >= (float) config('cartoon.alert_share') ? 'is-warn' : '');
                @endphp
                <div class="ct-meter">
                    <div class="ct-meter-top">
                        <span><i data-lucide="{{ $meterIcon }}" class="lucide-icon"></i> {{ $meterLabel }}</span>
                        <strong>{{ $meterIsMoney ? $usageMoney($meterUsed) : number_format($meterUsed) }} / {{ $meterIsMoney ? $usageMoney($meterCap) : number_format($meterCap) }}</strong>
                    </div>
                    <div class="ct-meter-bar"><span class="{{ $meterState }}" style="width: {{ round($meterShare * 100, 1) }}%"></span></div>
                </div>
            @endforeach
        </div>

        <div class="ct-refusals">
            <span class="ct-refusals-label"><i data-lucide="shield-x" class="lucide-icon"></i> Refused today</span>
            @forelse ($usage['refusals'] as $refusalReason => $refusalTotal)
                <span class="ct-refusal">{{ \App\Models\CartoonRefusal::REASONS[$refusalReason] ?? $refusalReason }} <strong>{{ number_format($refusalTotal) }}</strong></span>
            @empty
                <span class="ct-refusal is-none">None</span>
            @endforelse
        </div>
    </div>
</div>
