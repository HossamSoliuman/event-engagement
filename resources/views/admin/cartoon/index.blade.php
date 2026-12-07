@extends('layouts.admin')
@section('title', 'AI Cartoon — ' . $event->name)
@section('page-title')
    <i data-lucide="sparkles" class="lucide-icon"></i> AI Cartoon
@endsection

@section('topbar-actions')
    <a href="{{ route('admin.events.show', $event) }}" class="btn btn-secondary btn-sm"><i data-lucide="arrow-left" class="lucide-icon"></i> Event</a>
@endsection

@php
    $ctForm = (string) old('_form');
    $ctTab = match (true) {
        $ctForm === 'test' => 'test',
        $ctForm === 'settings' => 'settings',
        str_starts_with($ctForm, 'sponsor-') => 'sponsors',
        default => 'gallery',
    };
    $ctTabs = [
        'gallery' => ['images', 'Gallery', $statusCounts['all']],
        'sponsors' => ['badge-check', 'Sponsors', $sponsors->count()],
        'settings' => ['sliders-horizontal', 'Settings', null],
        'test' => ['flask-conical', 'Test', null],
    ];
@endphp

@section('content')
    @include('admin.cartoon._styles')

    @unless ($event->module_cartoon)
        <div class="alert alert-info mb-3">
            <i data-lucide="eye-off" class="lucide-icon"></i>
            AI Cartoon is switched off, so guests can't see it yet. Switch it on under Module Controls on the event page.
        </div>
    @endunless

    @unless ($hasApiKey)
        <div class="alert alert-error mb-3">
            <i data-lucide="key-round" class="lucide-icon"></i>
            Cartoon generation isn't set up on this server yet, so no cartoon can be made.
        </div>
    @endunless

    @include('admin.cartoon._stats')
    @include('admin.cartoon._usage')

    <nav class="tabs ct-tabs" role="tablist" aria-label="AI Cartoon sections">
        @foreach ($ctTabs as $tab => [$tabIcon, $tabLabel, $tabCount])
            <button type="button" class="tab {{ $ctTab === $tab ? 'active' : '' }}" role="tab" id="ct-tab-{{ $tab }}"
                aria-controls="ct-panel-{{ $tab }}" aria-selected="{{ $ctTab === $tab ? 'true' : 'false' }}" data-ct-tab="{{ $tab }}">
                <i data-lucide="{{ $tabIcon }}" class="lucide-icon"></i> {{ $tabLabel }}
                @if ($tabCount !== null)
                    <span class="tab-count" @if ($tab === 'gallery') data-count="all" @endif>{{ number_format($tabCount) }}</span>
                @endif
            </button>
        @endforeach
    </nav>

    <section class="ct-panel" id="ct-panel-gallery" role="tabpanel" aria-labelledby="ct-tab-gallery" data-ct-panel="gallery" @if ($ctTab !== 'gallery') hidden @endif>
        @include('admin.cartoon._gallery')
    </section>

    <section class="ct-panel" id="ct-panel-sponsors" role="tabpanel" aria-labelledby="ct-tab-sponsors" data-ct-panel="sponsors" @if ($ctTab !== 'sponsors') hidden @endif>
        @include('admin.cartoon._sponsors')
    </section>

    <section class="ct-panel" id="ct-panel-settings" role="tabpanel" aria-labelledby="ct-tab-settings" data-ct-panel="settings" @if ($ctTab !== 'settings') hidden @endif>
        @include('admin.cartoon._settings')
    </section>

    <section class="ct-panel" id="ct-panel-test" role="tabpanel" aria-labelledby="ct-tab-test" data-ct-panel="test" @if ($ctTab !== 'test') hidden @endif>
        @include('admin.cartoon._test')
    </section>

    @include('admin.cartoon._sponsor-dialogs')
    @include('admin.cartoon._scripts')
@endsection
