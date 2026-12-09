{{-- AI Cartoon on the guest page: upload a selfie, follow it while it is drawn, then save or share it. --}}
@php
    $cartoonConfig = $event->cartoonConfig();
    $myCartoons = $myCartoons ?? [];
    $cartoonsLeft = $cartoonsLeft ?? 0;
    $cartoonLimit = $cartoonLimit ?? null;
    $cartoonPass = $cartoonPass ?? '';
    $cartoonLimitTexts = $cartoonLimitTexts ?? [];
    $cartoonPrivacy = $privacyUrl !== '#'
        ? fn (string $label) => ' <a href="' . e($privacyUrl) . '" target="_blank" style="color:var(--p);text-decoration:underline;text-underline-offset:2px">' . e($label) . '</a>'
        : fn (string $label) => '';
    $cartoonConsentEn = e($cartoonConfig['consent_text_en']) . $cartoonPrivacy('Privacy Policy');
    $cartoonConsentDe = e($cartoonConfig['consent_text_de']) . $cartoonPrivacy('Datenschutzerklärung');
    $cartoonDescEn = $event->cartoon_desc ?: 'Send a selfie and get yourself back as a ski racer or biathlete cartoon.';
    $cartoonDescDe = $event->cartoon_desc ?: 'Schick ein Selfie und erhalte dich als Skirennläufer oder Biathlet im Cartoon-Stil.';
    $cartoonStyleCount = count($cartoonConfig['styles']);
    $cartoonTips = [
        ['scan-face', 'Face the camera', 'Gesicht zur Kamera'],
        ['sun', 'Good light', 'Gutes Licht'],
        ['glasses', 'No sunglasses', 'Keine Sonnenbrille'],
    ];
@endphp

<div class="module-screen" id="screen-cartoon">
    <div class="mod-header">
        <button class="mod-back" onclick="closeModule('cartoon')" aria-label="Back"><i data-lucide="arrow-left" class="lucide-icon"></i></button>
        <div class="mod-header-title"><i data-lucide="sparkles" class="lucide-icon"></i><span>{{ $event->cartoon_title }}</span></div>
    </div>
    <div class="mod-body">
        <style>
            #screen-cartoon { --ct: #a855f7; --ct-ring: color-mix(in srgb, var(--text) 14%, transparent); }
            #screen-cartoon .mod-header-title { display: flex; align-items: center; gap: 8px; min-width: 0; }
            #screen-cartoon .mod-header-title span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
            #screen-cartoon .mod-header-title .lucide-icon, #screen-cartoon .s-icon .lucide-icon { color: var(--ct); flex-shrink: 0; }
            .ct-wrap { max-width: 480px; margin: 0 auto; }

            .ct-hero { text-align: center; margin-bottom: 22px; }
            .ct-hero-art { display: flex; align-items: center; justify-content: center; gap: 14px; margin: 4px 0 18px; }
            .ct-hero-card { display: flex; flex-direction: column; align-items: center; gap: 8px; }
            .ct-hero-card b { width: 74px; height: 94px; border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 34px; }
            .ct-hero-card small { font-size: 10.5px; font-weight: 700; letter-spacing: 1.4px; text-transform: uppercase; color: var(--muted); }
            .ct-hero-you b { background: var(--card); border: 1px solid var(--border); color: var(--muted); transform: rotate(-6deg); }
            .ct-hero-toon b { background: linear-gradient(150deg, #a855f7, #ec4899 55%, #f59e0b); color: #fff; transform: rotate(6deg); box-shadow: 0 12px 28px rgba(168, 85, 247, .35); position: relative; }
            .ct-hero-toon b::after { content: ''; position: absolute; inset: 0; border-radius: inherit; box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .25); }
            .ct-hero-arrow { color: var(--ct); font-size: 22px; display: flex; animation: ctNudge 2.4s ease-in-out infinite; }
            @keyframes ctNudge { 50% { transform: translateX(4px); } }
            .ct-hero-text { color: var(--muted); font-size: 14.5px; line-height: 1.55; max-width: 340px; margin: 0 auto; }
            .ct-badge { display: inline-flex; align-items: center; gap: 6px; margin-top: 12px; padding: 6px 12px; border-radius: 999px; font-size: 12px; font-weight: 600; color: var(--text); background: color-mix(in srgb, var(--ct) 16%, transparent); border: 1px solid color-mix(in srgb, var(--ct) 35%, transparent); }
            .ct-badge .lucide-icon { color: var(--ct); }

            .ct-zone { padding: 28px 16px 24px; display: flex; flex-direction: column; align-items: center; gap: 4px; border-color: color-mix(in srgb, var(--text) 22%, transparent); }
            .ct-zone:hover { border-color: var(--ct); }
            .ct-zone strong { font-size: 15px; color: var(--text); }
            .ct-zone span { font-size: 13px; color: var(--muted); }
            .ct-face { width: 80px; height: 80px; margin-bottom: 12px; display: flex; align-items: center; justify-content: center; font-size: 38px; color: var(--ct); border-radius: 8px;
                background:
                    linear-gradient(var(--ct), var(--ct)) top left / 20px 3px no-repeat, linear-gradient(var(--ct), var(--ct)) top left / 3px 20px no-repeat,
                    linear-gradient(var(--ct), var(--ct)) top right / 20px 3px no-repeat, linear-gradient(var(--ct), var(--ct)) top right / 3px 20px no-repeat,
                    linear-gradient(var(--ct), var(--ct)) bottom left / 20px 3px no-repeat, linear-gradient(var(--ct), var(--ct)) bottom left / 3px 20px no-repeat,
                    linear-gradient(var(--ct), var(--ct)) bottom right / 20px 3px no-repeat, linear-gradient(var(--ct), var(--ct)) bottom right / 3px 20px no-repeat; }
            .ct-face .lucide-icon { stroke-width: 1.5px; }
            .ct-tips { list-style: none; display: flex; flex-wrap: wrap; justify-content: center; gap: 6px; margin-top: 12px; }
            .ct-tips li { display: inline-flex; align-items: center; gap: 5px; padding: 5px 10px; border-radius: 999px; font-size: 12px; color: var(--muted); background: var(--card); border: 1px solid var(--border); }

            .ct-photo { position: relative; display: block; width: 100%; aspect-ratio: 4 / 5; max-height: 380px; border-radius: var(--r); overflow: hidden; cursor: pointer; background: var(--card); box-shadow: 0 0 0 1px var(--ct-ring); }
            .ct-photo img { width: 100%; height: 100%; object-fit: cover; display: block; }
            .ct-photo-change { position: absolute; right: 10px; bottom: 10px; display: inline-flex; align-items: center; gap: 6px; padding: 8px 12px; border-radius: 999px; font-size: 13px; font-weight: 600; color: #fff; background: rgba(0, 0, 0, .55); backdrop-filter: blur(8px); }

            .ct-submit { margin-top: 16px; }
            .ct-left { margin-top: 10px; text-align: center; color: var(--muted); font-size: 12.5px; }

            .ct-wait { text-align: center; padding: 18px 0 8px; }
            .ct-magic-wrap { position: relative; width: 172px; margin: 0 auto 24px; }
            .ct-magic { position: relative; width: 172px; height: 216px; border-radius: 22px; overflow: hidden; display: flex; align-items: center; justify-content: center;
                background: radial-gradient(circle at 50% 40%, rgba(168, 85, 247, .38), rgba(168, 85, 247, .08) 70%), var(--card);
                box-shadow: 0 0 0 1px rgba(168, 85, 247, .45), 0 18px 46px rgba(168, 85, 247, .28); animation: ctGlow 2.6s ease-in-out infinite; }
            @keyframes ctGlow { 50% { box-shadow: 0 0 0 1px rgba(168, 85, 247, .7), 0 18px 60px rgba(168, 85, 247, .5); } }
            .ct-magic img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; filter: saturate(.55) contrast(1.05); }
            .ct-magic::after { content: ''; position: absolute; inset: 0; background: linear-gradient(160deg, rgba(168, 85, 247, .35), rgba(236, 72, 153, .15) 60%, rgba(245, 158, 11, .2)); mix-blend-mode: soft-light; }
            .ct-magic-icon { font-size: 54px; color: var(--ct); animation: ctPulse 1.6s ease-in-out infinite; }
            .ct-magic.has-photo .ct-magic-icon { display: none; }
            @keyframes ctPulse { 50% { transform: scale(1.12) rotate(8deg); opacity: .75; } }
            .ct-scan { position: absolute; left: 0; right: 0; top: 0; height: 46%; z-index: 1; background: linear-gradient(to bottom, transparent, rgba(168, 85, 247, .28) 85%, rgba(255, 255, 255, .95) 99%, transparent); animation: ctScan 2.2s ease-in-out infinite alternate; pointer-events: none; }
            @keyframes ctScan { from { transform: translateY(-100%); } to { transform: translateY(118%); } }
            .ct-twinkle { position: absolute; color: #fbbf24; font-size: 20px; animation: ctTwinkle 2s ease-in-out infinite; }
            .ct-tw1 { top: -10px; left: -12px; }
            .ct-tw2 { top: 38%; right: -16px; font-size: 16px; animation-delay: .7s; color: #f0abfc; }
            .ct-tw3 { bottom: -8px; left: 16%; font-size: 14px; animation-delay: 1.3s; }
            @keyframes ctTwinkle { 0%, 100% { transform: scale(.3) rotate(0); opacity: 0; } 50% { transform: scale(1) rotate(25deg); opacity: 1; } }
            .ct-wait h3 { font-family: var(--font-h); font-size: 22px; margin-bottom: 8px; }
            .ct-wait-text { color: var(--muted); font-size: 14px; line-height: 1.5; min-height: 21px; }
            .ct-progress { height: 6px; max-width: 260px; margin: 18px auto 0; border-radius: 3px; overflow: hidden; background: var(--card); box-shadow: inset 0 0 0 1px var(--border); }
            .ct-progress span { display: block; height: 100%; width: 4%; border-radius: 3px; background: linear-gradient(90deg, #a855f7, #ec4899); transition: width .9s linear; }
            .ct-progress.is-queued span { width: 30% !important; transition: none; animation: ctSlide 1.4s ease-in-out infinite; }
            @keyframes ctSlide { from { transform: translateX(-100%); } to { transform: translateX(340%); } }
            .ct-note { display: flex; align-items: flex-start; justify-content: center; gap: 6px; color: var(--muted); font-size: 12.5px; line-height: 1.55; margin: 22px auto 0; max-width: 320px; }
            .ct-note .lucide-icon { flex-shrink: 0; margin-top: 2px; }

            .ct-result { text-align: center; }
            .ct-result-title { display: flex; align-items: center; justify-content: center; gap: 8px; font-family: var(--font-h); font-size: 21px; font-weight: 800; margin-bottom: 14px; }
            .ct-result-title .lucide-icon { color: var(--ct); }
            .ct-art { position: relative; display: block; width: fit-content; max-width: 100%; margin: 0 auto 16px; padding: 0; border: 0; border-radius: 16px; overflow: hidden; cursor: zoom-in; background: var(--card); box-shadow: 0 0 0 1px var(--ct-ring), 0 18px 44px rgba(0, 0, 0, .4); }
            .ct-art img { display: block; width: auto; height: auto; max-width: 100%; max-height: max(300px, calc(100dvh - 310px)); }
            .ct-art.is-loading { width: min(100%, 260px); aspect-ratio: 1200 / 2056; background: linear-gradient(110deg, var(--card) 30%, rgba(168, 85, 247, .18) 50%, var(--card) 70%) 0 0 / 250% 100%; animation: ctShimmer 1.5s linear infinite; }
            .ct-art.is-loading img { position: absolute; opacity: 0; }
            .ct-art-zoom { position: absolute; right: 10px; bottom: 10px; width: 34px; height: 34px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #fff; background: rgba(0, 0, 0, .5); backdrop-filter: blur(8px); font-size: 16px; }
            .ct-art.is-loading .ct-art-zoom { display: none; }
            .ct-reveal { animation: ctReveal .8s cubic-bezier(.2, .9, .3, 1.2) both; }
            @keyframes ctReveal { from { opacity: 0; transform: scale(.85) rotate(-2deg); filter: blur(10px); } to { opacity: 1; transform: none; filter: none; } }
            @keyframes ctShimmer { to { background-position: -250% 0; } }
            .ct-actions { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 10px; }
            .ct-actions.is-single { grid-template-columns: 1fr; }
            .ct-actions .btn-main { text-decoration: none; }
            .ct-secondary { width: 100%; background: var(--card); color: var(--text); border: 1px solid var(--border); border-radius: 12px; padding: 14px; font-size: 15px; font-weight: 700; font-family: var(--font-h); cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; transition: background .15s; }
            .ct-secondary:hover { background: color-mix(in srgb, var(--text) 12%, transparent); }
            .ct-secondary:active { transform: scale(.98); }
            .ct-pill { font-family: var(--font-b); font-size: 11.5px; font-weight: 700; padding: 3px 8px; border-radius: 999px; color: var(--text); background: color-mix(in srgb, var(--ct) 28%, transparent); }

            .ct-problem { text-align: center; padding: 28px 0 8px; }
            .ct-problem-icon { width: 76px; height: 76px; margin: 0 auto 16px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 34px; color: #f87171; background: rgba(248, 113, 113, .14); }
            .ct-problem h3 { font-family: var(--font-h); font-size: 22px; margin-bottom: 8px; }
            .ct-problem p { color: var(--muted); font-size: 14px; line-height: 1.5; }
            .ct-problem .btn-main { margin-top: 22px; }

            .ct-mine { margin-top: 30px; }
            .ct-mine-head { display: flex; align-items: center; gap: 8px; margin-bottom: 12px; }
            .ct-mine-title { font-size: 11px; font-weight: 700; letter-spacing: 1.5px; text-transform: uppercase; color: var(--muted); }
            .ct-mine-count { font-size: 11px; font-weight: 700; min-width: 20px; height: 20px; padding: 0 6px; border-radius: 999px; display: inline-flex; align-items: center; justify-content: center; color: var(--text); background: var(--card); border: 1px solid var(--border); }
            .ct-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
            .ct-thumb { position: relative; aspect-ratio: 1200 / 2056; border-radius: 12px; overflow: hidden; border: 1px solid var(--border); background: var(--card); padding: 0; cursor: pointer; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 6px; color: var(--muted); font-size: 11px; font-weight: 600; transition: transform .15s, box-shadow .15s; }
            .ct-thumb:hover { transform: translateY(-2px); }
            .ct-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
            .ct-thumb .lucide-icon { font-size: 20px; color: var(--ct); }
            .ct-thumb.is-waiting { background: linear-gradient(110deg, var(--card) 30%, rgba(168, 85, 247, .22) 50%, var(--card) 70%) 0 0 / 250% 100%; animation: ctShimmer 1.6s linear infinite; }
            .ct-thumb.active { border-color: var(--ct); box-shadow: 0 0 0 2px rgba(168, 85, 247, .45); }

            .ct-viewer { position: fixed; inset: 0; z-index: 300; display: flex; align-items: center; justify-content: center; padding: max(env(safe-area-inset-top, 0px), 16px) 16px max(env(safe-area-inset-bottom, 0px), 16px); background: rgba(0, 0, 0, .92); cursor: zoom-out; animation: ctFade .2s ease-out; }
            .ct-viewer img { max-width: 100%; max-height: 100%; object-fit: contain; border-radius: 10px; }
            .ct-viewer-close { position: absolute; top: max(env(safe-area-inset-top, 0px), 14px); right: 14px; width: 40px; height: 40px; border-radius: 50%; border: 0; display: flex; align-items: center; justify-content: center; font-size: 20px; color: #fff; background: rgba(255, 255, 255, .14); cursor: pointer; }
            @keyframes ctFade { from { opacity: 0; } }

            .ct-file { position: absolute; width: 1px; height: 1px; opacity: 0; overflow: hidden; pointer-events: none; }
            .ct-file:focus-visible + #ctPickArea .ct-zone { border-color: var(--ct); }
            .ct-hp { position: absolute; left: -10000px; top: auto; width: 1px; height: 1px; overflow: hidden; }

            @media (prefers-reduced-motion: reduce) {
                #screen-cartoon *, #screen-cartoon *::before, #screen-cartoon *::after { animation: none !important; transition: none !important; }
            }
        </style>

        <div class="ct-wrap">
            <div id="ctStart">
                <div class="ct-hero">
                    <div class="ct-hero-art" aria-hidden="true">
                        <div class="ct-hero-card ct-hero-you"><b><i data-lucide="scan-face" class="lucide-icon"></i></b><small>Selfie</small></div>
                        <span class="ct-hero-arrow"><i data-lucide="arrow-right" class="lucide-icon"></i></span>
                        <div class="ct-hero-card ct-hero-toon"><b><i data-lucide="mountain-snow" class="lucide-icon"></i></b><small>Cartoon</small></div>
                    </div>
                    <p class="ct-hero-text" data-en="{{ $cartoonDescEn }}" data-de="{{ $cartoonDescDe }}">{{ $t($cartoonDescEn, $cartoonDescDe) }}</p>
                    @if ($cartoonStyleCount > 1)
                        <span class="ct-badge"><i data-lucide="palette" class="lucide-icon"></i><span data-en="{{ $cartoonStyleCount }} art styles, yours is a surprise" data-de="{{ $cartoonStyleCount }} Kunststile, deiner ist eine Überraschung">{{ $t("{$cartoonStyleCount} art styles, yours is a surprise", "{$cartoonStyleCount} Kunststile, deiner ist eine Überraschung") }}</span></span>
                    @endif
                </div>

                <div id="ctForm" @if ($cartoonsLeft === 0) hidden @endif>
                    <input type="file" class="ct-file" id="ctInput" accept="image/*" aria-label="Choose a selfie">
                    <div id="ctPickArea">
                        <label class="upload-zone ct-zone" id="ctZone" for="ctInput">
                            <div class="ct-face"><i data-lucide="scan-face" class="lucide-icon"></i></div>
                            <strong data-en="Tap to take a selfie" data-de="Selfie aufnehmen">{{ $t('Tap to take a selfie', 'Selfie aufnehmen') }}</strong>
                            <span data-en="or choose a photo from your gallery" data-de="oder ein Foto aus der Galerie wählen">{{ $t('or choose a photo from your gallery', 'oder ein Foto aus der Galerie wählen') }}</span>
                        </label>
                        <ul class="ct-tips">
                            @foreach ($cartoonTips as [$tipIcon, $tipEn, $tipDe])
                                <li><i data-lucide="{{ $tipIcon }}" class="lucide-icon"></i><span data-en="{{ $tipEn }}" data-de="{{ $tipDe }}">{{ $t($tipEn, $tipDe) }}</span></li>
                            @endforeach
                        </ul>
                    </div>

                    <label class="ct-photo" id="ctPhoto" for="ctInput" hidden>
                        <img id="ctPreview" src="" alt="">
                        <span class="ct-photo-change"><i data-lucide="refresh-cw" class="lucide-icon"></i><span data-en="Change photo" data-de="Foto ändern">{{ $t('Change photo', 'Foto ändern') }}</span></span>
                    </label>

                    <div class="ct-hp" aria-hidden="true">
                        <label for="ctContactUrl">Leave this field empty</label>
                        <input type="text" id="ctContactUrl" name="contact_url" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="gdpr-box" id="gdpr-box-cartoon" style="margin-top:16px">
                        <label class="gdpr-row">
                            <input type="checkbox" id="gdpr-cartoon">
                            <span class="gdpr-text" data-html data-en="{{ $cartoonConsentEn }}" data-de="{{ $cartoonConsentDe }}">{!! $t($cartoonConsentEn, $cartoonConsentDe) !!}</span>
                        </label>
                        <div class="gdpr-error" id="gdpr-err-cartoon"></div>
                    </div>

                    <div class="ct-submit">
                        <button class="btn-main" id="ctBtn" onclick="ctSubmit()" disabled>
                            <span id="ctBtnIdle" data-html data-en='<i data-lucide="wand-sparkles" class="lucide-icon"></i> Create my cartoon' data-de='<i data-lucide="wand-sparkles" class="lucide-icon"></i> Cartoon erstellen'><i data-lucide="wand-sparkles" class="lucide-icon"></i> {{ $t('Create my cartoon', 'Cartoon erstellen') }}</span>
                            <span id="ctBtnBusy" hidden><i data-lucide="loader-circle" class="lucide-icon lucide-spin"></i> <span data-en="Sending your selfie…" data-de="Selfie wird gesendet…">{{ $t('Sending your selfie…', 'Selfie wird gesendet…') }}</span></span>
                        </button>
                        <p class="ct-left" id="ctLeft"></p>
                    </div>
                </div>

                <div class="glass" id="ctLimit" style="text-align:center" @if ($cartoonsLeft > 0) hidden @endif>
                    <div class="s-icon" style="font-size:40px;margin-bottom:8px"><i data-lucide="party-popper" class="lucide-icon"></i></div>
                    <p id="ctLimitText" style="color:var(--muted);font-size:14px;line-height:1.55"></p>
                </div>
            </div>

            <div class="ct-wait" id="ctWaiting" hidden>
                <div class="ct-magic-wrap" aria-hidden="true">
                    <div class="ct-magic" id="ctMagic">
                        <img id="ctWaitPhoto" src="" alt="" hidden>
                        <i data-lucide="wand-sparkles" class="lucide-icon ct-magic-icon"></i>
                        <span class="ct-scan"></span>
                    </div>
                    <i data-lucide="sparkle" class="lucide-icon ct-twinkle ct-tw1"></i>
                    <i data-lucide="sparkle" class="lucide-icon ct-twinkle ct-tw2"></i>
                    <i data-lucide="sparkle" class="lucide-icon ct-twinkle ct-tw3"></i>
                </div>
                <h3 id="ctWaitTitle"></h3>
                <p class="ct-wait-text" id="ctWaitText" aria-live="polite"></p>
                <div class="ct-progress" id="ctProgressBar" role="progressbar" aria-valuemin="0" aria-valuemax="100"><span id="ctProgress"></span></div>
                <p class="ct-note"><i data-lucide="bell" class="lucide-icon"></i><span data-en="You can leave this page. Your cartoon waits for you under My cartoons." data-de="Du kannst die Seite verlassen. Dein Cartoon wartet unter Meine Cartoons auf dich.">{{ $t('You can leave this page. Your cartoon waits for you under My cartoons.', 'Du kannst die Seite verlassen. Dein Cartoon wartet unter Meine Cartoons auf dich.') }}</span></p>
            </div>

            <div class="ct-result" id="ctResult" hidden>
                <h3 class="ct-result-title"><i data-lucide="sparkles" class="lucide-icon"></i><span data-en="Your cartoon is ready!" data-de="Dein Cartoon ist fertig!">{{ $t('Your cartoon is ready!', 'Dein Cartoon ist fertig!') }}</span></h3>
                <button type="button" class="ct-art" id="ctArt" onclick="ctZoom()" aria-label="View full size">
                    <img id="ctResultImg" src="" alt="{{ $event->cartoon_title }}">
                    <span class="ct-art-zoom"><i data-lucide="maximize-2" class="lucide-icon"></i></span>
                </button>
                <div class="ct-actions" id="ctActions">
                    <a class="btn-main" id="ctDownload" href="#" download>
                        <span data-html data-en='<i data-lucide="download" class="lucide-icon"></i> Save' data-de='<i data-lucide="download" class="lucide-icon"></i> Speichern'><i data-lucide="download" class="lucide-icon"></i> {{ $t('Save', 'Speichern') }}</span>
                    </a>
                    <button class="ct-secondary" id="ctShare" onclick="ctShare()">
                        <span data-html data-en='<i data-lucide="share-2" class="lucide-icon"></i> Share' data-de='<i data-lucide="share-2" class="lucide-icon"></i> Teilen'><i data-lucide="share-2" class="lucide-icon"></i> {{ $t('Share', 'Teilen') }}</span>
                    </button>
                </div>
                <button class="ct-secondary" id="ctAgain" onclick="ctShowStart()">
                    <span data-html data-en='<i data-lucide="plus" class="lucide-icon"></i> Make another' data-de='<i data-lucide="plus" class="lucide-icon"></i> Noch einen erstellen'><i data-lucide="plus" class="lucide-icon"></i> {{ $t('Make another', 'Noch einen erstellen') }}</span>
                    <span class="ct-pill" id="ctAgainLeft"></span>
                </button>
            </div>

            <div class="ct-problem" id="ctProblem" hidden>
                <div class="ct-problem-icon"><i data-lucide="image-off" class="lucide-icon"></i></div>
                <h3 data-en="No cartoon this time" data-de="Diesmal kein Cartoon">{{ $t('No cartoon this time', 'Diesmal kein Cartoon') }}</h3>
                <p id="ctProblemText"></p>
                <ul class="ct-tips">
                    @foreach ($cartoonTips as [$tipIcon, $tipEn, $tipDe])
                        <li><i data-lucide="{{ $tipIcon }}" class="lucide-icon"></i><span data-en="{{ $tipEn }}" data-de="{{ $tipDe }}">{{ $t($tipEn, $tipDe) }}</span></li>
                    @endforeach
                </ul>
                <button class="btn-main" onclick="ctShowStart()">
                    <span data-html data-en='<i data-lucide="camera" class="lucide-icon"></i> Try another photo' data-de='<i data-lucide="camera" class="lucide-icon"></i> Anderes Foto versuchen'><i data-lucide="camera" class="lucide-icon"></i> {{ $t('Try another photo', 'Anderes Foto versuchen') }}</span>
                </button>
            </div>

            <div class="ct-mine" id="ctMine" @if ($myCartoons === []) hidden @endif>
                <div class="ct-mine-head">
                    <span class="ct-mine-title" data-en="My cartoons" data-de="Meine Cartoons">{{ $t('My cartoons', 'Meine Cartoons') }}</span>
                    <span class="ct-mine-count" id="ctMineCount">{{ count($myCartoons) }}</span>
                </div>
                <div class="ct-grid" id="ctStrip"></div>
            </div>
        </div>

        <div class="ct-viewer" id="ctViewer" hidden onclick="ctCloseViewer()">
            <img id="ctViewerImg" src="" alt="{{ $event->cartoon_title }}">
            <button type="button" class="ct-viewer-close" aria-label="Close"><i data-lucide="x" class="lucide-icon"></i></button>
        </div>
    </div>
</div>

<script>
    (() => {
        const STORE_URL = @json(route('cartoon.guest.store', $event->slug));
        const PASS = @json($cartoonPass);
        const LIMIT_TEXT = @json($cartoonLimitTexts);
        const TITLE = @json($event->cartoon_title);
        const VIEWS = ['ctStart', 'ctWaiting', 'ctResult', 'ctProblem'];
        /** What the waiting screen says after this many seconds of drawing. */
        const STAGES = [
            [0, 'Studying your face…', 'Dein Gesicht wird studiert…'],
            [15, 'Putting you in the race…', 'Du kommst ins Rennen…'],
            [40, 'Adding colour and snow…', 'Farbe und Schnee kommen dazu…'],
            [70, 'Adding the finishing touches…', 'Der letzte Schliff…'],
            [140, 'Almost there. Thanks for waiting!', 'Gleich geschafft. Danke fürs Warten!'],
        ];
        const CAN_SHARE_FILES = (() => {
            try {
                return !!navigator.canShare?.({ files: [new File([''], 'cartoon.jpg', { type: 'image/jpeg' })] });
            } catch {
                return false;
            }
        })();

        let cartoons = @json($myCartoons);
        let left = @json($cartoonsLeft);
        let limit = @json($cartoonLimit);
        let view = 'ctStart';
        let photo = null;
        let photoUrl = null;
        let pickId = 0;
        let openId = 0;
        let shownId = null;
        let waitingCartoon = null;
        let pollTimer = null;
        let tickTimer = null;
        let shareFile = null;
        const selfies = {};
        const drawingSince = {};

        const $ = id => document.getElementById(id);
        const pick = (en, de) => (typeof lang !== 'undefined' && lang === 'de') ? de : en;

        /** Sets text that follows the EN/DE switch. */
        function say(el, en, de) {
            el.dataset.en = en;
            el.dataset.de = de;
            el.textContent = pick(en, de);
        }

        function show(next) {
            view = next;
            VIEWS.forEach(id => $(id).hidden = id !== next);
            if (next !== 'ctWaiting') {
                clearInterval(tickTimer);
                waitingCartoon = null;
            }
            renderStrip();
            window.scrollTo(0, 0);
        }

        function renderLeft() {
            $('ctForm').hidden = left === 0;
            $('ctLimit').hidden = left !== 0;
            if (left === 0) {
                const [en, de] = LIMIT_TEXT[limit] || LIMIT_TEXT.guest_limit || ['', ''];
                say($('ctLimitText'), en, de);
            }
            say($('ctLeft'), left === 1 ? '1 cartoon left' : `${left} cartoons left`, left === 1 ? 'Noch 1 Cartoon' : `Noch ${left} Cartoons`);
            say($('ctAgainLeft'), `${left} left`, `Noch ${left}`);
            $('ctAgain').hidden = left === 0;
        }

        function renderStrip() {
            const strip = $('ctStrip');
            const onlyOneShown = cartoons.length === 1 && cartoons[0].id === shownId && view !== 'ctStart';
            $('ctMine').hidden = cartoons.length === 0 || onlyOneShown;
            $('ctMineCount').textContent = cartoons.length;
            strip.innerHTML = '';
            cartoons.forEach(cartoon => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'ct-thumb'
                    + (cartoon.status === 'done' ? '' : ' is-waiting')
                    + (cartoon.id === shownId && view !== 'ctStart' ? ' active' : '');
                button.setAttribute('aria-label', pick('Open cartoon', 'Cartoon öffnen'));
                if (cartoon.status === 'done') {
                    const img = document.createElement('img');
                    img.src = cartoon.thumbnail_url;
                    img.alt = '';
                    img.loading = 'lazy';
                    button.appendChild(img);
                } else {
                    button.innerHTML = '<i data-lucide="loader-circle" class="lucide-icon lucide-spin"></i>'
                        + `<span data-en="Drawing…" data-de="Wird gezeichnet…">${pick('Drawing…', 'Wird gezeichnet…')}</span>`;
                }
                button.addEventListener('click', () => open(cartoon));
                strip.appendChild(button);
            });
            window.lucide?.createIcons();
        }

        function remember(cartoon) {
            const index = cartoons.findIndex(item => item.id === cartoon.id);
            if (cartoon.status === 'failed') {
                if (index !== -1) cartoons.splice(index, 1);
            } else if (index === -1) {
                cartoons.unshift(cartoon);
            } else {
                cartoons[index] = cartoon;
            }
            renderStrip();
        }

        async function open(cartoon, reveal = false) {
            const id = ++openId;
            shownId = cartoon.id;
            if (cartoon.status === 'done') {
                if (reveal) {
                    clearInterval(tickTimer);
                    setProgress(100);
                    try {
                        const preload = new Image();
                        preload.src = cartoon.image_url;
                        await Promise.race([preload.decode(), new Promise(resolve => setTimeout(resolve, 2000))]);
                    } catch {
                        // Show it anyway; the result screen has its own loading state.
                    }
                    if (id !== openId) return;
                }
                showResult(cartoon, reveal);
            } else if (cartoon.status === 'failed') {
                say($('ctProblemText'), cartoon.error_en, cartoon.error_de);
                show('ctProblem');
            } else {
                renderWaiting(cartoon);
                show('ctWaiting');
                waitingCartoon = cartoon;
                clearInterval(tickTimer);
                tickTimer = setInterval(updateWaiting, 1000);
                schedulePoll();
            }
        }

        function showResult(cartoon, reveal) {
            const art = $('ctArt');
            const img = $('ctResultImg');
            art.classList.remove('ct-reveal');
            if (img.getAttribute('src') !== cartoon.image_url) {
                art.classList.add('is-loading');
                img.src = cartoon.image_url;
            }
            $('ctDownload').href = cartoon.download_url;
            show('ctResult');
            if (reveal) {
                void art.offsetWidth;
                art.classList.add('ct-reveal');
                navigator.vibrate?.(80);
            }
            prepareShare(cartoon);
        }

        function renderWaiting(cartoon) {
            waitingCartoon = cartoon;
            const selfie = selfies[cartoon.id];
            $('ctWaitPhoto').hidden = !selfie;
            if (selfie && $('ctWaitPhoto').getAttribute('src') !== selfie) {
                $('ctWaitPhoto').src = selfie;
            }
            $('ctMagic').classList.toggle('has-photo', !!selfie);
            if (cartoon.drawing && !drawingSince[cartoon.id]) {
                drawingSince[cartoon.id] = Date.now() - (cartoon.drawing_for || 0) * 1000;
            }
            updateWaiting();
        }

        function updateWaiting() {
            const cartoon = waitingCartoon;
            if (!cartoon) return;
            const bar = $('ctProgressBar');
            if (!cartoon.drawing) {
                const ahead = cartoon.ahead || 0;
                bar.classList.add('is-queued');
                bar.removeAttribute('aria-valuenow');
                say($('ctWaitTitle'), 'Your cartoon is in line', 'Dein Cartoon ist in der Warteschlange');
                if (ahead > 0) {
                    say($('ctWaitText'),
                        ahead === 1 ? '1 cartoon is ahead of yours.' : `${ahead} cartoons are ahead of yours.`,
                        ahead === 1 ? 'Vor deinem ist noch 1 Cartoon dran.' : `Vor deinem sind noch ${ahead} Cartoons dran.`);
                } else {
                    say($('ctWaitText'), "You're next. The artist is getting ready.", 'Du bist als Nächstes dran. Der Zeichner macht sich bereit.');
                }
                return;
            }
            const seconds = (Date.now() - drawingSince[cartoon.id]) / 1000;
            let stage = STAGES[0];
            STAGES.forEach(item => { if (seconds >= item[0]) stage = item; });
            bar.classList.remove('is-queued');
            setProgress(8 + 87 * (1 - Math.exp(-seconds / 45)));
            say($('ctWaitTitle'), 'Drawing your cartoon…', 'Dein Cartoon wird gezeichnet…');
            say($('ctWaitText'), stage[1], stage[2]);
        }

        function setProgress(percent) {
            $('ctProgressBar').classList.remove('is-queued');
            $('ctProgress').style.width = `${Math.min(100, percent)}%`;
            $('ctProgressBar').setAttribute('aria-valuenow', Math.round(percent));
        }

        function schedulePoll() {
            clearTimeout(pollTimer);
            if (cartoons.some(cartoon => cartoon.status === 'waiting')) {
                pollTimer = setTimeout(poll, 4000);
            }
        }

        async function poll() {
            const waiting = cartoons.filter(cartoon => cartoon.status === 'waiting');
            for (const cartoon of waiting) {
                try {
                    const response = await fetch(cartoon.status_url, { headers: { Accept: 'application/json' } });
                    if (!response.ok) continue;
                    const data = await response.json();
                    const fresh = data.cartoon;
                    left = data.left;
                    limit = data.limit;
                    remember(fresh);
                    if (fresh.id === shownId && view === 'ctWaiting') {
                        fresh.status === 'waiting' ? renderWaiting(fresh) : open(fresh, true);
                    } else if (fresh.status === 'done') {
                        toast(pick('Your cartoon is ready!', 'Dein Cartoon ist fertig!'));
                    }
                } catch {
                    // Try again on the next tick.
                }
            }
            renderLeft();
            schedulePoll();
        }

        /** Fetches the cartoon file ahead of a tap on Share, so the share sheet opens right away. */
        async function prepareShare(cartoon) {
            if (!CAN_SHARE_FILES || shareFile?.id === cartoon.id) return;
            shareFile = { id: cartoon.id, file: null };
            try {
                const file = await cartoonFile(cartoon);
                if (shareFile.id === cartoon.id) shareFile.file = file;
            } catch {
                // Share fetches it again on tap.
            }
        }

        async function cartoonFile(cartoon) {
            const blob = await (await fetch(cartoon.download_url)).blob();
            return new File([blob], `cartoon-${cartoon.id}.jpg`, { type: blob.type || 'image/jpeg' });
        }

        function choosePhoto(file) {
            const id = ++pickId;
            photo = null;
            busy(false);
            photoUrl = URL.createObjectURL(file);
            $('ctPreview').src = photoUrl;
            $('ctPhoto').hidden = false;
            $('ctPickArea').hidden = true;
            return id;
        }

        function busy(on) {
            $('ctBtn').disabled = on || !photo;
            $('ctBtnIdle').hidden = on;
            $('ctBtnBusy').hidden = !on;
        }

        window.ctShowStart = function () {
            photo = null;
            photoUrl = null;
            pickId++;
            $('ctInput').value = '';
            $('ctPhoto').hidden = true;
            $('ctPickArea').hidden = false;
            busy(false);
            renderLeft();
            show('ctStart');
        };

        window.ctOpen = function () {
            const waiting = cartoons.find(cartoon => cartoon.status === 'waiting');
            if (waiting) {
                open(waiting);
            }
        };

        window.ctZoom = function () {
            const src = $('ctResultImg').getAttribute('src');
            if (!src || $('ctArt').classList.contains('is-loading')) return;
            $('ctViewerImg').src = src;
            $('ctViewer').hidden = false;
            document.body.style.overflow = 'hidden';
        };

        window.ctCloseViewer = function () {
            $('ctViewer').hidden = true;
            document.body.style.overflow = '';
        };

        $('ctInput').addEventListener('change', async event => {
            const file = event.target.files[0];
            if (!file) return;
            const id = choosePhoto(file);
            const compressed = typeof compressPhoto === 'function' ? await compressPhoto(file) : file;
            if (id !== pickId) return;
            photo = compressed;
            busy(false);
        });

        $('ctResultImg').addEventListener('load', () => $('ctArt').classList.remove('is-loading'));
        $('ctResultImg').addEventListener('error', () => $('ctArt').classList.remove('is-loading'));

        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && !$('ctViewer').hidden) ctCloseViewer();
        });

        window.ctSubmit = async function () {
            if (!photo || !checkGdpr('cartoon')) return;
            busy(true);
            const body = new FormData();
            body.append('photo', photo);
            body.append('consent', '1');
            body.append('pass', PASS);
            body.append('contact_url', $('ctContactUrl').value);
            try {
                const response = await fetch(STORE_URL, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                    body,
                });
                const data = await response.json().catch(() => ({}));
                if (response.ok && data.success) {
                    if (photoUrl) selfies[data.cartoon.id] = photoUrl;
                    left = data.left;
                    limit = data.limit;
                    remember(data.cartoon);
                    busy(false);
                    open(data.cartoon);
                    return;
                }
                if (data.closes) {
                    left = 0;
                    limit = data.reason;
                    renderLeft();
                }
                const message = response.status === 429
                    ? pick('Too many tries. Please wait a minute.', 'Zu viele Versuche. Bitte warte eine Minute.')
                    : response.status === 419
                        ? pick('This page expired. Please reload it.', 'Diese Seite ist abgelaufen. Bitte neu laden.')
                        : (pick(data.message_en, data.message_de) || data.message || pick('Upload failed. Please try again.', 'Hochladen fehlgeschlagen. Bitte versuche es erneut.'));
                toast(message, true);
            } catch {
                toast(pick('No connection. Please try again.', 'Keine Verbindung. Bitte versuche es erneut.'), true);
            }
            busy(false);
        };

        window.ctShare = async function () {
            const cartoon = cartoons.find(item => item.id === shownId);
            if (!cartoon?.download_url) return;
            try {
                const file = shareFile?.id === cartoon.id && shareFile.file ? shareFile.file : await cartoonFile(cartoon);
                if (navigator.canShare?.({ files: [file] })) {
                    await navigator.share({ files: [file], title: TITLE });
                    return;
                }
            } catch (error) {
                if (error?.name === 'AbortError') return;
            }
            $('ctDownload').click();
        };

        $('ctShare').hidden = !CAN_SHARE_FILES;
        $('ctActions').classList.toggle('is-single', !CAN_SHARE_FILES);

        document.addEventListener('DOMContentLoaded', () => {
            renderLeft();
            renderStrip();
            schedulePoll();
        });
    })();
</script>
