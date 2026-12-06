<div class="stats-grid" id="ctStats">
    <div class="stat-card">
        <div class="stat-label">Cartoons</div>
        <div class="stat-value c-blue" data-count="done">{{ number_format($statusCounts['done']) }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">In line</div>
        <div class="stat-value" data-count="waiting">{{ number_format($statusCounts['waiting']) }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Failed</div>
        <div class="stat-value" data-count="failed">{{ number_format($statusCounts['failed']) }}</div>
    </div>
    @if ($routePrefix === 'admin.')
        <div class="stat-card" title="{{ number_format($spend['guest_tokens']) }} tokens for guests, {{ number_format($spend['test_tokens']) }} for tests">
            <div class="stat-label">AI spend</div>
            <div class="stat-value">{{ $spend['cost'] !== null ? '$' . number_format($spend['cost'], 2) : number_format($spend['guest_tokens'] + $spend['test_tokens']) }}</div>
            <div class="stat-change">{{ $spend['cost'] !== null ? number_format($spend['images']) . ' images' : 'output tokens · ' . number_format($spend['images']) . ' images' }}</div>
        </div>
    @else
        <div class="stat-card">
            <div class="stat-label">Sponsors</div>
            <div class="stat-value">{{ $sponsors->where('is_active', true)->count() }}</div>
        </div>
    @endif
</div>
