{{-- The guest cartoons, shared by the admin and moderator consoles; $routePrefix picks the route set. --}}
@php
    $ctFilterNames = ['all' => 'All', 'done' => 'Done', 'waiting' => 'In line', 'failed' => 'Failed'];
@endphp

<div class="card mb-3 ct-section" id="ct-gallery">
    <div class="card-header ct-gallery-head">
        <h3><i data-lucide="images" class="lucide-icon"></i> Gallery</h3>
        <div class="ct-filters">
            @foreach ($ctFilterNames as $filter => $filterName)
                <a href="{{ route($routePrefix . 'cartoon.index', ['event' => $event, 'status' => $filter === 'all' ? null : $filter]) }}#ct-gallery"
                    class="ct-filter {{ $galleryFilter === $filter ? 'active' : '' }}">{{ $filterName }}<span data-count="{{ $filter }}">{{ $statusCounts[$filter] }}</span></a>
            @endforeach
        </div>
    </div>
    <div class="card-body">
        @if ($gallery->isEmpty())
            <div class="empty-state" style="padding:32px 24px">
                <div class="empty-icon"><i data-lucide="images" class="lucide-icon"></i></div>
                <h3>No cartoons here yet</h3>
                <p>Guest cartoons show up here as soon as they are uploaded.</p>
                @if ($routePrefix === 'admin.' && $galleryFilter === 'all')
                    <div class="ct-empty-actions">
                        <button type="button" class="btn btn-secondary btn-sm" data-ct-go="sponsors"><i data-lucide="badge-check" class="lucide-icon"></i> Set Up Sponsors</button>
                        <button type="button" class="btn btn-secondary btn-sm" data-ct-go="test"><i data-lucide="flask-conical" class="lucide-icon"></i> Run a Test</button>
                    </div>
                @endif
            </div>
        @else
            <div class="ct-grid">
                @foreach ($gallery as $cartoon)
                    @include('admin.cartoon._card', ['cartoon' => $cartoon, 'actions' => $cartoonActions])
                @endforeach
            </div>
        @endif
    </div>
    @if ($gallery->hasPages())
        <div style="padding:0 18px 14px">{{ $gallery->links() }}</div>
    @endif
</div>
