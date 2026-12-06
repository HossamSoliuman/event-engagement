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
    <div class="stat-card">
        <div class="stat-label">Sponsors</div>
        <div class="stat-value">{{ $sponsors->where('is_active', true)->count() }}</div>
    </div>
</div>
