@push('styles')
    <style>
        .ct-columns { gap: 16px; align-items: start; }
        .ct-section { scroll-margin-top: 84px; }
        .ct-checks { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 8px; }
        .ct-check { display: flex; align-items: center; gap: 8px; padding: 8px 10px; border: 1px solid var(--border); border-radius: 8px; background: var(--dark); font-size: 13px; cursor: pointer; }
        .ct-check input { width: 15px; height: 15px; accent-color: var(--red); cursor: pointer; flex-shrink: 0; }
        .ct-check:has(input:checked) { border-color: color-mix(in srgb, var(--red) 55%, var(--border)); }
        .ct-switch { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 10px 0; border-bottom: 1px solid var(--border); font-size: 13px; }
        .ct-switch:last-child { border-bottom: none; }
        .ct-color { display: flex; gap: 8px; align-items: center; }
        .ct-color input[type="color"] { width: 40px; height: 38px; padding: 2px; border: 1px solid var(--border); border-radius: 8px; background: var(--dark); cursor: pointer; flex-shrink: 0; }
        .ct-color .form-control { flex: 1; min-width: 0; }
        .ct-radios { display: flex; flex-wrap: wrap; gap: 8px; }
        .ct-radios .ct-check { flex: 1; min-width: 120px; }

        .ct-sponsor { position: relative; border-bottom: 1px solid var(--border); padding: 14px 18px; scroll-margin-top: 84px; }
        .ct-sponsor:last-child { border-bottom: none; }
        .ct-sponsor.is-paused .ct-sponsor-main { opacity: .5; }
        .ct-sponsor.ct-dragging { z-index: 5; background: var(--card2); border-radius: 10px; box-shadow: 0 14px 34px rgba(0, 0, 0, .5), 0 0 0 1px var(--red); }
        .ct-sponsor-row { display: flex; align-items: center; gap: 12px; }
        .ct-drag { display: flex; align-items: center; justify-content: center; width: 22px; height: 26px; margin: 0 -6px 0 -8px; border-radius: 6px; color: var(--muted); opacity: .55; cursor: grab; touch-action: none; flex-shrink: 0; }
        .ct-drag:hover { opacity: 1; color: var(--text); background: rgba(255, 255, 255, .05); }
        body.ct-sorting, body.ct-sorting * { cursor: grabbing !important; user-select: none; }
        .ct-sponsor-main { display: flex; align-items: center; gap: 12px; flex: 1; min-width: 0; }
        .ct-preview { display: flex; align-items: center; justify-content: center; width: 112px; height: 64px; border-radius: 10px; flex-shrink: 0; }
        .ct-preview-card { display: flex; align-items: center; justify-content: center; padding: 6px 9px; border-radius: 6px; max-width: 92px; }
        .ct-preview-card img { display: block; max-width: 74px; max-height: 30px; object-fit: contain; }
        .ct-sponsor-name { font-weight: 700; font-size: 14px; word-break: break-word; }
        .ct-sponsor-meta { margin-top: 3px; font-size: 11.5px; color: var(--muted); line-height: 1.5; }
        .ct-sponsor-actions { display: flex; gap: 2px; flex-shrink: 0; }
        .ct-sponsor-actions form { display: contents; }
        .ct-sponsor-edit { margin: 14px 0 4px; }
        .ct-order-error { margin: 12px 18px 0; }

        .ct-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); gap: 14px; }
        .ct-card { display: flex; flex-direction: column; border: 1px solid var(--border); border-radius: 12px; background: var(--card2); overflow: hidden; scroll-margin-top: 84px; }
        .ct-card-media { position: relative; aspect-ratio: 1200 / 2056; background: var(--dark); display: flex; align-items: center; justify-content: center; }
        .ct-card-media img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .ct-card-state { display: flex; flex-direction: column; align-items: center; gap: 8px; padding: 14px; text-align: center; color: var(--muted); font-size: 12px; line-height: 1.45; }
        .ct-card-state .lucide-icon { width: 26px; height: 26px; }
        .ct-card[data-status="failed"] .ct-card-state { color: #f87171; }
        .ct-spin { animation: ctSpin 1.1s linear infinite; }
        @keyframes ctSpin { to { transform: rotate(360deg); } }
        .ct-card-badge { position: absolute; top: 8px; left: 8px; }
        .ct-card-body { padding: 10px 12px; font-size: 11.5px; color: var(--muted); line-height: 1.5; flex: 1; }
        .ct-card-body strong { color: var(--text); font-weight: 600; }
        .ct-card-actions { display: flex; flex-wrap: wrap; gap: 4px; padding: 0 8px 10px; }
        .ct-card-actions form { display: contents; }
        .ct-card [data-when] { display: none; }
        .ct-card[data-status="done"] [data-when~="done"],
        .ct-card[data-status="failed"] [data-when~="failed"],
        .ct-card[data-status="pending"] [data-when~="waiting"],
        .ct-card[data-status="processing"] [data-when~="waiting"] { display: revert; }
        .ct-card[data-status="done"] .ct-card-actions [data-when~="done"],
        .ct-card[data-status="failed"] .ct-card-actions [data-when~="failed"] { display: inline-flex; }
        .badge-processing { background: rgba(59, 130, 246, .12); color: #60a5fa; }

        .ct-filters { display: flex; flex-wrap: wrap; gap: 6px; }
        .ct-filter { padding: 5px 12px; border-radius: 20px; border: 1px solid var(--border); color: var(--muted); font-size: 12px; font-weight: 600; text-decoration: none; }
        .ct-filter:hover { color: var(--text); }
        .ct-filter.active { border-color: var(--red); color: var(--text); background: color-mix(in srgb, var(--red) 12%, transparent); }
        .ct-filter span { opacity: .7; margin-left: 4px; }

        .ct-counts td, .ct-counts th { padding: 10px 18px; }
        @media (max-width: 560px) {
            .ct-sponsor-row { flex-wrap: wrap; }
            .ct-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
        }
    </style>
@endpush
