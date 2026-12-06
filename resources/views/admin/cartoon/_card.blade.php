{{-- One cartoon in the test list or the gallery. $actions lists the buttons shown; $routePrefix picks the route set. --}}
@php
    $ctRoute = fn (string $name) => route($routePrefix . 'cartoon.' . $name, [$event, $cartoon]);
    $ctBadges = [
        'pending' => ['badge-pending', 'In line'],
        'processing' => ['badge-processing', 'Drawing'],
        'done' => ['badge-approved', 'Done'],
        'failed' => ['badge-rejected', 'Failed'],
    ];
@endphp

<div class="ct-card" id="ct-cartoon-{{ $cartoon->id }}" data-cartoon="{{ $cartoon->id }}" data-status="{{ $cartoon->status }}">
    <div class="ct-card-media">
        @if ($cartoon->isDone())
            <a href="{{ $cartoon->framed_url }}" target="_blank" rel="noopener" style="display:contents">
                <img src="{{ $cartoon->thumbnail_url }}" alt="Cartoon {{ $cartoon->id }}" loading="lazy" data-ct-thumb>
            </a>
        @else
            <img src="" alt="Cartoon {{ $cartoon->id }}" data-ct-thumb hidden>
            <div class="ct-card-state">
                <span data-when="waiting"><i data-lucide="loader-circle" class="lucide-icon ct-spin"></i></span>
                <span data-when="failed"><i data-lucide="triangle-alert" class="lucide-icon"></i></span>
                <span data-ct-message>
                    @if ($cartoon->isFailed())
                        {{ \Illuminate\Support\Str::limit($cartoon->error ?: 'Failed', 140) }}
                    @elseif ($cartoon->isProcessing())
                        Drawing…
                    @else
                        In line
                    @endif
                </span>
            </div>
        @endif
        @php [$ctBadgeClass, $ctBadgeText] = $ctBadges[$cartoon->status] ?? ['badge-inactive', $cartoon->status]; @endphp
        <span class="badge {{ $ctBadgeClass }} ct-card-badge" data-ct-badge>{{ $ctBadgeText }}</span>
    </div>
    <div class="ct-card-body">
        <strong>{{ $cartoon->styleName() }}</strong> · {{ $cartoon->sceneName() }}<br>
        {{ $cartoon->mainSponsor?->name ?? 'No sponsor' }} · {{ $cartoon->placementName() }}
        @if ($cartoon->coSponsor)
            <br>Co: {{ $cartoon->coSponsor->name }}
        @endif
        @if ($cartoon->bubble)
            <br>“{{ $cartoon->bubble }}”
        @endif
        <br>{{ $cartoon->created_at->diffForHumans() }}
    </div>
    <div class="ct-card-actions">
        @if (in_array('download', $actions, true))
            <a href="{{ $ctRoute('download') }}" class="btn btn-ghost btn-sm" data-when="done" title="Download" aria-label="Download"><i data-lucide="download" class="lucide-icon"></i></a>
        @endif
        @if (in_array('reframe', $actions, true) && $cartoon->raw_path)
            <form method="POST" action="{{ $ctRoute('reframe') }}" data-when="done">
                @csrf
                <button class="btn btn-ghost btn-sm" title="Apply the current frame" aria-label="Apply the current frame"><i data-lucide="frame" class="lucide-icon"></i></button>
            </form>
        @endif
        @if (in_array('retry', $actions, true) && $cartoon->photo_path)
            <form method="POST" action="{{ $ctRoute('retry') }}" data-when="failed">
                @csrf
                <button class="btn btn-ghost btn-sm" title="Try again" aria-label="Try again"><i data-lucide="rotate-ccw" class="lucide-icon"></i> Retry</button>
            </form>
        @endif
        @if (in_array('delete', $actions, true))
            <form method="POST" action="{{ $ctRoute('destroy') }}"
                data-confirm="Delete this cartoon?" data-confirm-message="The photo and the cartoon are deleted for good." data-confirm-button="Delete" data-confirm-danger>
                @csrf @method('DELETE')
                <button class="btn btn-ghost btn-sm" title="Delete" aria-label="Delete" style="color:var(--red)"><i data-lucide="trash-2" class="lucide-icon"></i></button>
            </form>
        @endif
    </div>
</div>
