@php
    $ctOpenEdit = str_starts_with((string) old('_form'), 'sponsor-') && old('_form') !== 'sponsor-new' ? (int) substr(old('_form'), 8) : null;
    $ctAddOpen = $sponsors->isEmpty() || old('_form') === 'sponsor-new';
@endphp

<div class="card mb-3 ct-section" id="ct-sponsors">
    <div class="card-header">
        <h3><i data-lucide="badge-check" class="lucide-icon"></i> Sponsors ({{ $sponsors->count() }})</h3>
        <button type="button" class="btn btn-secondary btn-sm" onclick="ctToggleAdd()"><i data-lucide="plus" class="lucide-icon"></i> Add</button>
    </div>

    <div class="card-body" id="ctAddSponsor" @unless ($ctAddOpen) style="display:none" @endunless>
        @include('admin.cartoon._sponsor-form', ['action' => route('admin.cartoon.sponsors.store', $event), 'sponsor' => null])
    </div>

    <div class="alert alert-error ct-order-error" style="display:none">
        <span class="ct-order-error-text"></span> <a href="{{ route('admin.cartoon.index', $event) }}#ct-sponsors" style="color:inherit;font-weight:700">Reload</a>
    </div>

    <div class="ct-sponsor-list" data-reorder-url="{{ route('admin.cartoon.sponsors.reorder', $event) }}">
        @foreach ($sponsors as $sponsor)
            @php $ctFrame = $event->cartoonFrameColor($sponsor); @endphp
            <div class="ct-sponsor {{ $sponsor->is_active ? '' : 'is-paused' }}" id="ct-sponsor-{{ $sponsor->id }}" data-id="{{ $sponsor->id }}">
                <div class="ct-sponsor-row">
                    <div class="ct-drag" title="Drag to reorder" aria-hidden="true"><i data-lucide="grip-vertical" class="lucide-icon"></i></div>
                    <div class="ct-sponsor-main">
                        <div class="ct-preview" style="background:{{ $ctFrame }}" title="How the logo sits in the frame">
                            <div class="ct-preview-card" style="background:{{ $sponsor->card_color ?: '#ffffff' }}">
                                @if ($sponsor->processed_logo_url)
                                    <img src="{{ $sponsor->processed_logo_url }}" alt="{{ $sponsor->name }} logo">
                                @endif
                            </div>
                        </div>
                        <div style="min-width:0">
                            <div class="ct-sponsor-name">{{ $sponsor->name }}</div>
                            <div class="ct-sponsor-meta">
                                {{ $sponsor->roleLabel() }} · Share {{ $sponsor->share }}{{ $sponsor->is_active ? '' : ' · Paused' }}<br>
                                {{ $sponsor->canBeMain() ? $sponsor->placementSummary() : 'Bottom of the frame' }}
                            </div>
                        </div>
                    </div>
                    <div class="ct-sponsor-actions">
                        <form method="POST" action="{{ route('admin.cartoon.sponsors.toggle', [$event, $sponsor]) }}">
                            @csrf
                            <button class="btn btn-ghost btn-sm" title="{{ $sponsor->is_active ? 'Pause' : 'Activate' }}" aria-label="{{ $sponsor->is_active ? 'Pause' : 'Activate' }}">
                                <i data-lucide="{{ $sponsor->is_active ? 'pause' : 'play' }}" class="lucide-icon"></i>
                            </button>
                        </form>
                        <button type="button" class="btn btn-ghost btn-sm" title="Edit" aria-label="Edit" onclick="ctToggleEdit({{ $sponsor->id }})">
                            <i data-lucide="pencil" class="lucide-icon"></i>
                        </button>
                        <form method="POST" action="{{ route('admin.cartoon.sponsors.destroy', [$event, $sponsor]) }}"
                            data-confirm="Remove {{ $sponsor->name }}?" data-confirm-message="Cartoons already made keep their logo. New cartoons stop using this sponsor." data-confirm-button="Remove" data-confirm-danger>
                            @csrf @method('DELETE')
                            <button class="btn btn-ghost btn-sm" title="Remove" aria-label="Remove" style="color:var(--red)">
                                <i data-lucide="trash-2" class="lucide-icon"></i>
                            </button>
                        </form>
                    </div>
                </div>

                <div class="ct-sponsor-edit" id="ct-edit-{{ $sponsor->id }}" @if ($ctOpenEdit !== $sponsor->id) style="display:none" @endif>
                    @include('admin.cartoon._sponsor-form', ['action' => route('admin.cartoon.sponsors.update', [$event, $sponsor]), 'sponsor' => $sponsor])
                </div>
            </div>
        @endforeach
    </div>

    @if ($sponsors->isEmpty())
        <div class="empty-state" style="padding:24px">
            <div class="empty-icon"><i data-lucide="badge-check" class="lucide-icon"></i></div>
            <h3>No sponsors yet</h3>
            <p>Without a sponsor, cartoons get the event colour and logo in the frame.</p>
        </div>
    @endif
</div>
