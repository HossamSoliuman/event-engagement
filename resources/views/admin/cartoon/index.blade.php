@extends('layouts.admin')
@section('title', 'AI Cartoon — ' . $event->name)
@section('page-title')
    <i data-lucide="sparkles" class="lucide-icon"></i> AI Cartoon
@endsection

@section('topbar-actions')
    <a href="{{ route('admin.events.show', $event) }}" class="btn btn-secondary btn-sm"><i data-lucide="arrow-left" class="lucide-icon"></i> Event</a>
@endsection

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
            OPENAI_API_KEY is not set on this server, so no cartoon can be generated.
        </div>
    @endunless

    @include('admin.cartoon._stats')

    <div class="grid-2 ct-columns">
        <div>
            @include('admin.cartoon._settings')
            @include('admin.cartoon._sponsor-counts')
        </div>
        <div>
            @include('admin.cartoon._sponsors')
            @include('admin.cartoon._test')
        </div>
    </div>

    @include('admin.cartoon._gallery')
    @include('admin.cartoon._scripts')
@endsection
