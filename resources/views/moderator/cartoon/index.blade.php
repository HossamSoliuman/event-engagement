@extends('layouts.moderator')
@section('title', 'AI Cartoon — ' . $event->name)
@section('page-title')
    <i data-lucide="sparkles" class="lucide-icon"></i> AI Cartoon
@endsection

@section('topbar-actions')
    <a href="{{ route('moderator.dashboard', $event) }}" class="btn btn-secondary btn-sm"><i data-lucide="arrow-left" class="lucide-icon"></i> Dashboard</a>
@endsection

@section('content')
    @include('admin.cartoon._styles')
    @include('admin.cartoon._stats')
    @include('admin.cartoon._gallery')
    @include('admin.cartoon._scripts')
@endsection
