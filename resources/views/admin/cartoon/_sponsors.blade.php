<div class="ct-section" id="ct-sponsors">
    @if ($sponsors->isNotEmpty())
        <div class="ct-toolbar">
            <button type="button" class="btn btn-primary btn-sm" data-ct-open="ct-dialog-sponsor-new">
                <i data-lucide="plus" class="lucide-icon"></i> Add Sponsor
            </button>
        </div>
    @endif

    <div class="alert alert-error ct-order-error" style="display:none">
        <span class="ct-order-error-text"></span> <a href="{{ route('admin.cartoon.index', $event) }}#ct-sponsors" style="color:inherit;font-weight:700">Reload</a>
    </div>

    @if ($sponsors->isEmpty())
        <div class="card">
            <div class="empty-state" style="padding:40px 24px">
                <div class="empty-icon"><i data-lucide="badge-check" class="lucide-icon"></i></div>
                <h3>No sponsors yet</h3>
                <p>Without a sponsor, cartoons get the event colour and logo in the frame.</p>
                <button type="button" class="btn btn-primary btn-sm" style="margin-top:14px" data-ct-open="ct-dialog-sponsor-new">
                    <i data-lucide="plus" class="lucide-icon"></i> Add Sponsor
                </button>
            </div>
        </div>
    @else
        <div class="card ct-sponsor-list" data-reorder-url="{{ route('admin.cartoon.sponsors.reorder', $event) }}">
            @foreach ($sponsors as $sponsor)
                @php
                    $ctFrame = $event->cartoonFrameColor($sponsor);
                    $ctCount = $sponsorCounts[$sponsor->id] ?? ['main' => 0, 'co' => 0];
                @endphp
                <div class="ct-sponsor {{ $sponsor->is_active ? '' : 'is-paused' }}" id="ct-sponsor-{{ $sponsor->id }}" data-id="{{ $sponsor->id }}">
                    @if ($sponsors->count() > 1)
                        <div class="ct-drag" title="Drag to reorder" aria-hidden="true"><i data-lucide="grip-vertical" class="lucide-icon"></i></div>
                    @endif
                    <div class="ct-preview" style="background:{{ $ctFrame }}" title="How the logo sits in the frame">
                        <div class="ct-preview-card" style="background:{{ $sponsor->card_color ?: '#ffffff' }}">
                            @if ($sponsor->processed_logo_url)
                                <img src="{{ $sponsor->processed_logo_url }}" alt="{{ $sponsor->name }} logo">
                            @endif
                        </div>
                    </div>
                    <div class="ct-sponsor-info">
                        <div class="ct-sponsor-name">
                            {{ $sponsor->name }}
                            @unless ($sponsor->is_active)
                                <span class="badge badge-inactive">Paused</span>
                            @endunless
                        </div>
                        <div class="ct-sponsor-tags">
                            <span class="ct-tag">{{ $sponsor->roleLabel() }}</span>
                            <span class="ct-tag">Share {{ $sponsor->share }}</span>
                            <span class="ct-tag">{{ $sponsor->canBeMain() ? $sponsor->placementSummary() : 'Bottom of the frame' }}</span>
                        </div>
                    </div>
                    <div class="ct-tallies">
                        @if ($sponsor->canBeMain())
                            <div class="ct-tally"><strong>{{ number_format($ctCount['main']) }}</strong><span>as main</span></div>
                        @endif
                        @if ($sponsor->canBeCo())
                            <div class="ct-tally"><strong>{{ number_format($ctCount['co']) }}</strong><span>as co</span></div>
                        @endif
                    </div>
                    <div class="ct-sponsor-actions">
                        <form method="POST" action="{{ route('admin.cartoon.sponsors.toggle', [$event, $sponsor]) }}">
                            @csrf
                            <button class="btn btn-ghost btn-sm" title="{{ $sponsor->is_active ? 'Pause' : 'Activate' }}" aria-label="{{ $sponsor->is_active ? 'Pause' : 'Activate' }}">
                                <i data-lucide="{{ $sponsor->is_active ? 'pause' : 'play' }}" class="lucide-icon"></i>
                            </button>
                        </form>
                        <button type="button" class="btn btn-ghost btn-sm" title="Edit" aria-label="Edit {{ $sponsor->name }}" data-ct-open="ct-dialog-sponsor-{{ $sponsor->id }}">
                            <i data-lucide="pencil" class="lucide-icon"></i>
                        </button>
                        <form method="POST" action="{{ route('admin.cartoon.sponsors.destroy', [$event, $sponsor]) }}"
                            data-confirm="Remove {{ $sponsor->name }}?" data-confirm-message="Cartoons already made keep their logo. New cartoons stop using this sponsor." data-confirm-button="Remove" data-confirm-danger>
                            @csrf @method('DELETE')
                            <button class="btn btn-ghost btn-sm" title="Remove" aria-label="Remove {{ $sponsor->name }}" style="color:var(--red)">
                                <i data-lucide="trash-2" class="lucide-icon"></i>
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
