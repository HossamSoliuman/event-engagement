@push('styles')
    <style>
        .ct-section { scroll-margin-top: 84px; }
        .ct-panel > .ct-section { scroll-margin-top: 140px; }
        .ct-panel[hidden] { display: none; }
        .ct-error { color: #f87171; }
        .ct-wide { width: 100%; justify-content: center; }
        .ct-center { text-align: center; }
        .ct-stack { display: flex; flex-direction: column; gap: 16px; min-width: 0; }
        .ct-stack > .card + .card { margin-top: 0; }

        .ct-tabs { overflow-x: auto; scrollbar-width: none; }
        .ct-tabs::-webkit-scrollbar { display: none; }
        .ct-tabs .tab { display: inline-flex; align-items: center; gap: 7px; white-space: nowrap; }
        .ct-tabs .tab .lucide-icon { width: 15px; height: 15px; }
        .ct-tabs .tab-count { margin-left: 0; }

        .ct-toolbar { display: flex; justify-content: flex-end; gap: 8px; margin-bottom: 12px; }

        .ct-checks { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 8px; }
        .ct-check { display: flex; align-items: center; gap: 8px; padding: 8px 10px; border: 1px solid var(--border); border-radius: 8px; background: var(--dark); font-size: 13px; cursor: pointer; transition: border-color .15s, background .15s; }
        .ct-check:hover { border-color: #3a3a62; }
        .ct-check input { width: 15px; height: 15px; accent-color: var(--red); cursor: pointer; flex-shrink: 0; }
        .ct-check:has(input:checked) { border-color: color-mix(in srgb, var(--red) 55%, var(--border)); background: color-mix(in srgb, var(--red) 6%, var(--dark)); }

        .ct-bulk { display: flex; gap: 4px; }
        .ct-bulk button { padding: 4px 10px; border: 1px solid var(--border); border-radius: 20px; background: none; color: var(--muted); font: 600 11.5px 'DM Sans', sans-serif; cursor: pointer; }
        .ct-bulk button:hover { color: var(--text); border-color: #3a3a62; }

        .ct-segment { display: flex; padding: 3px; gap: 3px; border: 1px solid var(--border); border-radius: 10px; background: var(--dark); }
        .ct-segment label { position: relative; flex: 1; min-width: 0; cursor: pointer; }
        .ct-segment input { position: absolute; opacity: 0; pointer-events: none; }
        .ct-segment span { display: block; padding: 7px 10px; border-radius: 7px; text-align: center; font-size: 13px; font-weight: 600; color: var(--muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; transition: background .15s, color .15s; }
        .ct-segment label:hover span { color: var(--text); }
        .ct-segment input:checked + span { background: var(--red); color: #fff; }
        .ct-segment input:focus-visible + span { outline: 2px solid var(--red); outline-offset: 2px; }

        .ct-switch { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 11px 0; border-bottom: 1px solid var(--border); font-size: 13.5px; cursor: pointer; }
        .ct-switch:first-child { padding-top: 0; }
        .ct-switch:last-child { border-bottom: none; padding-bottom: 0; }
        .ct-frame-options { padding-top: 16px; }
        .ct-frame-options[hidden] { display: none; }
        .ct-frame-options .ct-switch { border-top: 1px solid var(--border); padding-top: 11px; }

        .ct-color { display: flex; gap: 8px; align-items: center; }
        .ct-color input[type="color"] { width: 40px; height: 38px; padding: 2px; border: 1px solid var(--border); border-radius: 8px; background: var(--dark); cursor: pointer; flex-shrink: 0; }
        .ct-color .form-control { flex: 1; min-width: 0; }

        .ct-picks { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; }
        .ct-picks-wide { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .ct-pick { position: relative; display: block; aspect-ratio: 1; border: 2px solid var(--border); border-radius: 12px; background: var(--dark); overflow: hidden; cursor: pointer; transition: border-color .15s, box-shadow .15s; }
        .ct-picks-wide .ct-pick { aspect-ratio: auto; }
        .ct-pick-strip { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 2px; }
        .ct-pick .ct-pick-strip img { height: auto; aspect-ratio: 3 / 4; }
        .ct-pick input { position: absolute; opacity: 0; pointer-events: none; }
        .ct-pick img { display: block; width: 100%; height: 100%; object-fit: cover; object-position: 50% 24%; filter: grayscale(1); opacity: .4; transition: filter .2s, opacity .2s, transform .3s; }
        .ct-pick:hover img { opacity: .7; }
        .ct-pick:has(input:checked) { border-color: var(--red); box-shadow: 0 6px 18px color-mix(in srgb, var(--red) 22%, transparent); }
        .ct-pick:has(input:checked) img { filter: none; opacity: 1; }
        .ct-pick:has(input:checked):hover img { transform: scale(1.04); }
        .ct-pick:has(input:focus-visible) { outline: 2px solid var(--red); outline-offset: 2px; }
        .ct-pick-name { position: absolute; left: 0; right: 0; bottom: 0; padding: 26px 10px 8px; background: linear-gradient(transparent, rgba(5, 5, 12, .9)); color: #fff; font-size: 12.5px; font-weight: 700; line-height: 1.25; }
        .ct-picks-wide .ct-pick-name { padding: 30px 14px 11px; font-size: 14px; }
        .ct-pick-mark { position: absolute; top: 7px; right: 7px; display: grid; place-items: center; width: 22px; height: 22px; border: 1.5px solid rgba(255, 255, 255, .55); border-radius: 50%; background: rgba(10, 10, 24, .55); color: transparent; transition: background .15s, border-color .15s; }
        .ct-pick-mark .lucide-icon { width: 13px; height: 13px; stroke-width: 3; }
        .ct-pick:has(input:checked) .ct-pick-mark { border-color: var(--red); background: var(--red); color: #fff; }

        .ct-frame { display: flex; align-items: flex-start; gap: 20px; }
        .ct-frame-controls { flex: 1; min-width: 0; }
        .ct-frame-controls > .ct-switch:has(+ .ct-frame-options[hidden]) { border-bottom: none; padding-bottom: 0; }
        .ct-fp { position: relative; width: 140px; flex-shrink: 0; aspect-ratio: 1200 / 2056; border-radius: 8px; background: var(--ct-frame); box-shadow: 0 12px 30px rgba(0, 0, 0, .45); overflow: hidden; transition: background .25s; }
        .ct-fp-band { position: absolute; left: 0; right: 0; display: flex; align-items: center; justify-content: center; }
        .ct-fp-top { top: 0; height: 11.19%; }
        .ct-fp-bottom { bottom: 0; height: 8.27%; }
        .ct-fp-art { position: absolute; top: 11.19%; left: 4%; width: 92%; height: 80.54%; object-fit: cover; border-radius: 4px; }
        .ct-fp.is-bare { aspect-ratio: 2 / 3; background: var(--dark); }
        .ct-fp.is-bare .ct-fp-band { display: none; }
        .ct-fp.is-bare .ct-fp-art { inset: 0; width: 100%; height: 100%; border-radius: 8px; }
        .ct-fp-logo { display: inline-flex; align-items: center; justify-content: center; padding: 3px 5px; border-radius: 3px; }
        .ct-fp-logo img { display: block; max-width: 47px; max-height: 14px; object-fit: contain; }
        .ct-fp-logo-sm img { max-width: 35px; max-height: 8px; }
        .ct-fp-logo-empty { background: rgba(255, 255, 255, .92); color: #55556a; font-size: 6.5px; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; padding: 4px 7px; }
        .ct-fp-logo-sm.ct-fp-logo-empty { padding: 2px 6px; font-size: 5.5px; }
        [data-ct-fp-co][hidden] { display: none; }

        .ct-extra { display: flex; align-items: center; gap: 16px; }
        .ct-extra + .ct-extra { margin-top: 14px; padding-top: 14px; border-top: 1px solid var(--border); }
        .ct-extra .ct-switch { flex: 1; min-width: 0; padding: 0; border: none; }
        .ct-extra-flow { flex-direction: column; align-items: stretch; gap: 12px; }
        .ct-bubble-art { position: relative; width: 84px; aspect-ratio: 2 / 3; flex-shrink: 0; border-radius: 8px; overflow: hidden; }
        .ct-bubble-art img { display: block; width: 100%; height: 100%; object-fit: cover; }
        .ct-bubble { position: absolute; top: 7px; left: 6px; padding: 3px 7px; border: 1.5px solid #111; border-radius: 999px; background: #fff; color: #111; font: italic 800 10px/1.15 'DM Sans', sans-serif; white-space: nowrap; transform: rotate(-5deg); transform-origin: 20% 100%; transition: opacity .2s, transform .2s; }
        .ct-bubble::after { content: ''; position: absolute; bottom: -4px; left: 13px; width: 6px; height: 6px; border-right: 1.5px solid #111; border-bottom: 1.5px solid #111; background: #fff; transform: rotate(45deg); }
        .ct-bubble-art.is-off .ct-bubble { opacity: 0; transform: rotate(-5deg) scale(.5); }

        .ct-flow { display: flex; align-items: center; flex-wrap: wrap; gap: 6px; }
        .ct-flow-step { display: inline-flex; align-items: center; gap: 6px; padding: 6px 11px; border: 1px solid color-mix(in srgb, var(--red) 45%, var(--border)); border-radius: 20px; background: color-mix(in srgb, var(--red) 10%, var(--dark)); font-size: 12px; font-weight: 600; transition: opacity .2s, background .2s, border-color .2s; }
        .ct-flow-step .lucide-icon { width: 14px; height: 14px; }
        .ct-flow-arrow { width: 15px; height: 15px; color: var(--muted); transition: opacity .2s; }
        .ct-flow.is-off .ct-flow-step:not(.is-on) { border-style: dashed; border-color: var(--border); background: none; color: var(--muted); opacity: .55; }
        .ct-flow.is-off .ct-flow-arrow { opacity: .3; }

        .ct-usage { margin-bottom: 20px; }
        .ct-meters { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 14px 18px; }
        .ct-meter { min-width: 0; }
        .ct-meter-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 7px; font-size: 12.5px; color: var(--muted); }
        .ct-meter-top span { display: inline-flex; align-items: center; gap: 6px; min-width: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .ct-meter-top .lucide-icon { width: 14px; height: 14px; flex-shrink: 0; }
        .ct-meter-top strong { color: var(--text); font-weight: 700; white-space: nowrap; }
        .ct-meter-bar { height: 6px; border-radius: 3px; background: var(--dark); border: 1px solid var(--border); overflow: hidden; }
        .ct-meter-bar span { display: block; height: 100%; border-radius: 3px; background: var(--green); transition: width .3s; }
        .ct-meter-bar span.is-warn { background: var(--gold); }
        .ct-meter-bar span.is-full { background: #f87171; }
        .ct-refusals { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; margin-top: 16px; padding-top: 14px; border-top: 1px solid var(--border); }
        .ct-refusals-label { display: inline-flex; align-items: center; gap: 6px; margin-right: 4px; font-size: 12.5px; color: var(--muted); }
        .ct-refusals-label .lucide-icon { width: 14px; height: 14px; }
        .ct-refusal { display: inline-flex; align-items: center; gap: 6px; padding: 3px 10px; border: 1px solid var(--border); border-radius: 20px; background: var(--dark); font-size: 12px; color: var(--muted); }
        .ct-refusal strong { color: var(--text); font-weight: 700; }
        .ct-refusal.is-none { border-style: dashed; }

        .ct-limits { display: flex; flex-direction: column; gap: 10px; margin-top: 16px; padding: 13px 14px; border: 1px solid var(--border); border-radius: 10px; background: var(--dark); }
        .ct-limit-row { display: flex; align-items: center; gap: 9px; font-size: 13px; color: var(--muted); }
        .ct-limit-row > .lucide-icon { width: 15px; height: 15px; flex-shrink: 0; }
        .ct-limit-row strong { color: var(--text); font-weight: 700; }
        .ct-limit-dots { display: inline-flex; align-items: center; gap: 3px; margin-left: auto; }
        .ct-limit-dots span { width: 9px; height: 13px; border-radius: 2px; background: var(--red); }
        .ct-limit-dots em { margin-left: 3px; font-style: normal; font-size: 11px; font-weight: 700; color: var(--muted); }

        .ct-consent { display: grid; grid-template-columns: minmax(0, 1fr) 210px; gap: 20px; align-items: start; }
        .ct-phone { padding: 10px; border: 1px solid var(--border); border-radius: 24px; background: #0d0d1c; box-shadow: 0 12px 30px rgba(0, 0, 0, .35); }
        .ct-phone-lang { display: flex; justify-content: center; gap: 4px; margin-bottom: 10px; }
        .ct-phone-lang button { padding: 3px 11px; border: 1px solid var(--border); border-radius: 20px; background: none; color: var(--muted); font: 700 10.5px 'DM Sans', sans-serif; cursor: pointer; }
        .ct-phone-lang button:hover { color: var(--text); }
        .ct-phone-lang button.active { border-color: var(--red); background: var(--red); color: #fff; }
        .ct-phone-screen { display: flex; flex-direction: column; gap: 11px; padding: 12px 10px; border-radius: 16px; background: var(--card2); }
        .ct-phone-zone { display: flex; flex-direction: column; align-items: center; gap: 6px; padding: 16px 8px; border: 1.5px dashed #3a3a62; border-radius: 12px; font-size: 11px; text-align: center; }
        .ct-phone-zone .lucide-icon { width: 22px; height: 22px; color: #a855f7; }
        .ct-phone-consent { display: flex; gap: 7px; font-size: 10.5px; line-height: 1.45; color: var(--muted); word-break: break-word; }
        .ct-phone-consent u { color: var(--ct-guest); text-underline-offset: 2px; }
        .ct-phone-box { display: grid; place-items: center; width: 13px; height: 13px; margin-top: 1px; flex-shrink: 0; border-radius: 3px; background: #a855f7; }
        .ct-phone-box .lucide-icon { width: 10px; height: 10px; color: #fff; stroke-width: 3; }
        .ct-phone-btn { display: flex; align-items: center; justify-content: center; gap: 6px; padding: 9px; border-radius: 10px; background: var(--ct-guest); color: var(--ct-guest-ink); font-size: 11.5px; font-weight: 700; }
        .ct-phone-btn .lucide-icon { width: 13px; height: 13px; }

        .ct-settings-grid { display: grid; grid-template-columns: minmax(0, 1.25fr) minmax(0, 1fr); gap: 16px; align-items: start; }
        .ct-savebar { position: sticky; bottom: 0; z-index: 20; display: flex; align-items: center; justify-content: flex-end; gap: 14px; margin-top: 16px; padding: 12px 16px; border: 1px solid var(--border); border-radius: 12px; background: color-mix(in srgb, var(--card) 92%, transparent); backdrop-filter: blur(8px); }
        .ct-savebar-state { display: inline-flex; align-items: center; gap: 6px; font-size: 12.5px; font-weight: 600; color: var(--gold); }
        .ct-savebar-state[hidden] { display: none; }
        .ct-savebar-state .lucide-icon { width: 13px; height: 13px; }
        .ct-settings.is-dirty .ct-savebar { border-color: color-mix(in srgb, var(--gold) 40%, var(--border)); }

        .ct-sponsor { position: relative; display: flex; align-items: center; gap: 14px; padding: 14px 18px; border-bottom: 1px solid var(--border); scroll-margin-top: 84px; background: var(--card); }
        .ct-sponsor:first-child { border-radius: 12px 12px 0 0; }
        .ct-sponsor:last-child { border-bottom: none; border-radius: 0 0 12px 12px; }
        .ct-sponsor:only-child { border-radius: 12px; }
        .ct-sponsor.is-paused .ct-preview, .ct-sponsor.is-paused .ct-sponsor-tags, .ct-sponsor.is-paused .ct-tallies { opacity: .45; }
        .ct-sponsor.ct-dragging { z-index: 5; background: var(--card2); border-radius: 10px; box-shadow: 0 14px 34px rgba(0, 0, 0, .5), 0 0 0 1px var(--red); }
        .ct-drag { display: flex; align-items: center; justify-content: center; width: 22px; height: 30px; margin: 0 -8px 0 -10px; border-radius: 6px; color: var(--muted); opacity: .55; cursor: grab; touch-action: none; flex-shrink: 0; }
        .ct-drag:hover { opacity: 1; color: var(--text); background: rgba(255, 255, 255, .05); }
        body.ct-sorting, body.ct-sorting * { cursor: grabbing !important; user-select: none; }
        .ct-preview { display: flex; align-items: center; justify-content: center; width: 112px; height: 64px; border-radius: 10px; flex-shrink: 0; }
        .ct-preview-card { display: flex; align-items: center; justify-content: center; padding: 6px 9px; border-radius: 6px; max-width: 92px; }
        .ct-preview-card img { display: block; max-width: 74px; max-height: 30px; object-fit: contain; }
        .ct-sponsor-info { flex: 1; min-width: 0; }
        .ct-sponsor-name { display: flex; align-items: center; flex-wrap: wrap; gap: 8px; font-weight: 700; font-size: 14.5px; word-break: break-word; }
        .ct-sponsor-tags { display: flex; flex-wrap: wrap; gap: 5px; margin-top: 7px; }
        .ct-tag { padding: 2px 9px; border-radius: 20px; background: rgba(255, 255, 255, .05); border: 1px solid var(--border); font-size: 11.5px; color: var(--muted); }
        .ct-tallies { display: flex; gap: 8px; flex-shrink: 0; }
        .ct-tally { min-width: 64px; padding: 6px 10px; border-radius: 9px; background: var(--dark); border: 1px solid var(--border); text-align: center; line-height: 1.2; }
        .ct-tally strong { display: block; font-size: 16px; font-weight: 700; }
        .ct-tally span { font-size: 10.5px; color: var(--muted); }
        .ct-sponsor-actions { display: flex; gap: 2px; flex-shrink: 0; }
        .ct-sponsor-actions form { display: contents; }
        .ct-order-error { margin-bottom: 12px; }

        .ct-modal { position: fixed; inset: 0; margin: auto; width: min(620px, calc(100vw - 32px)); max-height: calc(100vh - 32px); height: fit-content; padding: 0; border: 1px solid var(--border); border-radius: 16px; background: var(--card2); color: var(--text); box-shadow: 0 30px 80px rgba(0, 0, 0, .55); overflow: hidden; }
        .ct-modal::backdrop { background: rgba(5, 5, 12, .72); backdrop-filter: blur(4px); }
        .ct-modal[open] { display: flex; animation: ctModalIn .16s ease-out; }
        @keyframes ctModalIn { from { opacity: 0; transform: translateY(8px) scale(.98); } }
        .ct-modal-form { display: flex; flex-direction: column; width: 100%; max-height: calc(100vh - 34px); }
        .ct-modal-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 18px 22px; border-bottom: 1px solid var(--border); }
        .ct-modal-head h2 { margin: 0; font-family: 'Syne', sans-serif; font-size: 17px; font-weight: 700; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .ct-modal-close { display: grid; place-items: center; width: 32px; height: 32px; border: none; border-radius: 8px; background: none; color: var(--muted); cursor: pointer; flex-shrink: 0; }
        .ct-modal-close:hover { color: var(--text); background: rgba(255, 255, 255, .06); }
        .ct-modal-body { padding: 20px 22px; overflow-y: auto; }
        .ct-modal-body [hidden] { display: none; }
        .ct-modal-body .ct-switch { padding-bottom: 0; }
        .ct-modal-foot { display: flex; justify-content: flex-end; gap: 10px; padding: 14px 22px; border-top: 1px solid var(--border); }

        .ct-test-grid { display: grid; grid-template-columns: minmax(300px, 420px) minmax(0, 1fr); gap: 16px; align-items: start; }
        .ct-test-grid > .card + .card { margin-top: 0; }
        .ct-test-grid .ct-grid { grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); }

        .ct-panel .ct-gallery-head h3 { display: none; }
        .ct-empty-actions { display: flex; flex-wrap: wrap; justify-content: center; gap: 8px; margin-top: 16px; }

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

        .ct-flash { animation: ctFlash 1.6s ease-out; }
        @keyframes ctFlash { 0%, 30% { box-shadow: inset 0 0 0 2px var(--red); } 100% { box-shadow: inset 0 0 0 2px transparent; } }

        @media (max-width: 1100px) {
            .ct-settings-grid, .ct-test-grid { grid-template-columns: minmax(0, 1fr); }
        }
        @media (max-width: 760px) {
            .ct-sponsor { flex-wrap: wrap; }
            .ct-sponsor-info { flex-basis: calc(100% - 140px); }
            .ct-tallies { order: 5; }
            .ct-sponsor-actions { margin-left: auto; order: 6; }
        }
        @media (max-width: 700px) {
            .ct-picks { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .ct-consent { grid-template-columns: minmax(0, 1fr); }
            .ct-phone { width: 100%; max-width: 260px; margin: 0 auto; }
        }
        @media (max-width: 560px) {
            .ct-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
            .ct-picks { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .ct-picks-wide { grid-template-columns: minmax(0, 1fr); }
            .ct-frame { flex-direction: column; align-items: center; }
            .ct-frame-controls { width: 100%; }
            .ct-modal .form-row { grid-template-columns: minmax(0, 1fr); gap: 0; }
            .ct-segment span { padding: 7px 6px; font-size: 12.5px; }
        }
    </style>
@endpush
