{{-- AI Cartoon on the guest page: upload a selfie, wait while it is drawn, then download or share it. --}}
@php
    $cartoonConfig = $event->cartoonConfig();
    $myCartoons = $myCartoons ?? [];
    $cartoonsLeft = $cartoonsLeft ?? 0;
    $cartoonLimit = $cartoonLimit ?? null;
    $cartoonPrivacy = $privacyUrl !== '#'
        ? fn (string $label) => ' <a href="' . e($privacyUrl) . '" target="_blank" style="color:var(--p);text-decoration:underline;text-underline-offset:2px">' . e($label) . '</a>'
        : fn (string $label) => '';
    $cartoonConsentEn = e($cartoonConfig['consent_text_en']) . $cartoonPrivacy('Privacy Policy');
    $cartoonConsentDe = e($cartoonConfig['consent_text_de']) . $cartoonPrivacy('Datenschutzerklärung');
    $cartoonDescEn = $event->cartoon_desc ?: 'Send a selfie and get yourself back as a ski racer or biathlete cartoon.';
    $cartoonDescDe = $event->cartoon_desc ?: 'Schick ein Selfie und erhalte dich als Skirennläufer oder Biathlet im Cartoon-Stil.';
@endphp

<div class="module-screen" id="screen-cartoon">
    <div class="mod-header">
        <button class="mod-back" onclick="closeModule('cartoon')" aria-label="Back"><i data-lucide="arrow-left" class="lucide-icon"></i></button>
        <div class="mod-header-title"><i data-lucide="sparkles" class="lucide-icon"></i> {{ $event->cartoon_title }}</div>
    </div>
    <div class="mod-body">
        <style>
            #screen-cartoon .mod-header-title .lucide-icon, #screen-cartoon .section-title .lucide-icon, #screen-cartoon .s-icon .lucide-icon, #screen-cartoon .uz-icon .lucide-icon { color: #a855f7; }
            .ct-preview { width: 100%; max-height: 320px; object-fit: cover; border-radius: 14px; margin-bottom: 14px; display: block; }
            .ct-left { margin-top: 10px; text-align: center; color: var(--muted); font-size: 12px; }
            .ct-wait-art { width: 92px; height: 92px; margin: 0 auto 18px; border-radius: 50%; display: flex; align-items: center; justify-content: center; background: radial-gradient(circle, rgba(168, 85, 247, .28), rgba(168, 85, 247, 0) 70%); }
            .ct-wait-art .lucide-icon { width: 46px; height: 46px; color: #a855f7; animation: ctPulse 1.6s ease-in-out infinite; }
            @keyframes ctPulse { 50% { transform: scale(1.15) rotate(8deg); opacity: .75; } }
            .ct-wait-bar { height: 4px; border-radius: 2px; background: rgba(255, 255, 255, .08); overflow: hidden; margin: 18px auto 0; max-width: 240px; }
            .ct-wait-bar span { display: block; height: 100%; width: 35%; border-radius: 2px; background: #a855f7; animation: ctSlide 1.4s ease-in-out infinite; }
            @keyframes ctSlide { from { transform: translateX(-100%); } to { transform: translateX(290%); } }
            .ct-note { color: var(--muted); font-size: 12.5px; line-height: 1.55; margin-top: 14px; }
            .ct-result-img { width: 100%; max-width: 460px; border-radius: 16px; display: block; box-shadow: 0 18px 40px rgba(0, 0, 0, .45); margin: 0 auto 16px; }
            .ct-actions { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 10px; }
            .ct-actions .btn-main { text-decoration: none; }
            .ct-secondary { width: 100%; background: rgba(255, 255, 255, .08); color: var(--text); border: 1px solid var(--border); border-radius: 12px; padding: 14px; font-size: 15px; font-weight: 700; font-family: 'Syne', sans-serif; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; }
            .ct-secondary:active { transform: scale(.98); }
            .ct-mine { margin-top: 26px; }
            .ct-mine-title { font-size: 11px; font-weight: 700; letter-spacing: 1.5px; text-transform: uppercase; color: var(--muted); margin-bottom: 10px; }
            .ct-strip { display: flex; gap: 10px; overflow-x: auto; padding-bottom: 6px; scrollbar-width: thin; scrollbar-color: rgba(255, 255, 255, .18) transparent; }
            .ct-strip::-webkit-scrollbar { height: 6px; }
            .ct-strip::-webkit-scrollbar-track { background: transparent; }
            .ct-strip::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, .18); border-radius: 3px; }
            .ct-strip::-webkit-scrollbar-thumb:hover { background: rgba(255, 255, 255, .3); }
            .ct-strip::-webkit-scrollbar-button { display: none; }
            .ct-thumb { flex: 0 0 auto; width: 84px; aspect-ratio: 1200 / 2056; border-radius: 10px; overflow: hidden; border: 1px solid var(--border); background: var(--card); padding: 0; cursor: pointer; display: flex; align-items: center; justify-content: center; color: var(--muted); }
            .ct-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
            .ct-thumb.active { border-color: #a855f7; box-shadow: 0 0 0 2px rgba(168, 85, 247, .4); }
            .ct-problem-icon .lucide-icon { color: #f87171 !important; }
        </style>

        <div id="ctStart">
            <p class="section-title"><i data-lucide="sparkles" class="lucide-icon"></i> {{ $event->cartoon_title }}</p>
            <p class="section-desc" data-en="{{ $cartoonDescEn }}" data-de="{{ $cartoonDescDe }}">{{ $t($cartoonDescEn, $cartoonDescDe) }}</p>

            <div id="ctForm" @if ($cartoonsLeft === 0) hidden @endif>
                <img id="ctPreview" class="ct-preview" src="" alt="" hidden>
                <div class="upload-zone" id="ctZone">
                    <input type="file" id="ctInput" accept="image/*" aria-label="Choose a selfie">
                    <div class="uz-icon"><i data-lucide="scan-face" class="lucide-icon"></i></div>
                    <p><strong data-en="Tap to take a selfie" data-de="Selfie aufnehmen">{{ $t('Tap to take a selfie', 'Selfie aufnehmen') }}</strong><br>
                        <span data-en="or choose a photo from your gallery" data-de="oder ein Foto aus der Galerie wählen">{{ $t('or choose a photo from your gallery', 'oder ein Foto aus der Galerie wählen') }}</span><br>
                        <small style="color:var(--muted);font-size:11px">JPG · PNG · WEBP — max 10MB</small>
                    </p>
                </div>

                <div class="gdpr-box" id="gdpr-box-cartoon" style="margin-top:14px">
                    <label class="gdpr-row">
                        <input type="checkbox" id="gdpr-cartoon">
                        <span class="gdpr-text" data-html data-en="{{ $cartoonConsentEn }}" data-de="{{ $cartoonConsentDe }}">{!! $t($cartoonConsentEn, $cartoonConsentDe) !!}</span>
                    </label>
                    <div class="gdpr-error" id="gdpr-err-cartoon"></div>
                </div>

                <div style="margin-top:16px">
                    <button class="btn-main" id="ctBtn" onclick="ctSubmit()" disabled>
                        <span data-html data-en='<i data-lucide="wand-sparkles" class="lucide-icon"></i> Create my cartoon' data-de='<i data-lucide="wand-sparkles" class="lucide-icon"></i> Cartoon erstellen'><i data-lucide="wand-sparkles" class="lucide-icon"></i> {{ $t('Create my cartoon', 'Cartoon erstellen') }}</span>
                    </button>
                    <p class="ct-left" id="ctLeft"></p>
                </div>
            </div>

            <div class="glass" id="ctLimit" style="text-align:center" @if ($cartoonsLeft > 0) hidden @endif>
                <div class="s-icon" style="font-size:40px;margin-bottom:8px"><i data-lucide="party-popper" class="lucide-icon"></i></div>
                <p id="ctLimitText" style="color:var(--muted);font-size:14px;line-height:1.55"></p>
            </div>
        </div>

        <div class="success-state" id="ctWaiting" hidden>
            <div class="ct-wait-art"><i data-lucide="wand-sparkles" class="lucide-icon"></i></div>
            <h3 data-en="Drawing your cartoon…" data-de="Dein Cartoon wird gezeichnet…">{{ $t('Drawing your cartoon…', 'Dein Cartoon wird gezeichnet…') }}</h3>
            <p id="ctWaitText"></p>
            <div class="ct-wait-bar"><span></span></div>
            <p class="ct-note" data-en="You can leave this page. Your cartoon waits for you under My cartoons." data-de="Du kannst die Seite verlassen. Dein Cartoon wartet unter Meine Cartoons auf dich.">{{ $t('You can leave this page. Your cartoon waits for you under My cartoons.', 'Du kannst die Seite verlassen. Dein Cartoon wartet unter Meine Cartoons auf dich.') }}</p>
        </div>

        <div id="ctResult" hidden>
            <img id="ctResultImg" class="ct-result-img" src="" alt="{{ $event->cartoon_title }}">
            <div class="ct-actions">
                <a class="btn-main" id="ctDownload" href="#" download>
                    <span data-html data-en='<i data-lucide="download" class="lucide-icon"></i> Download' data-de='<i data-lucide="download" class="lucide-icon"></i> Speichern'><i data-lucide="download" class="lucide-icon"></i> {{ $t('Download', 'Speichern') }}</span>
                </a>
                <button class="ct-secondary" id="ctShare" onclick="ctShare()">
                    <span data-html data-en='<i data-lucide="share-2" class="lucide-icon"></i> Share' data-de='<i data-lucide="share-2" class="lucide-icon"></i> Teilen'><i data-lucide="share-2" class="lucide-icon"></i> {{ $t('Share', 'Teilen') }}</span>
                </button>
            </div>
            <button class="ct-secondary" id="ctAgain" onclick="ctShowStart()">
                <span data-html data-en='<i data-lucide="plus" class="lucide-icon"></i> Make another' data-de='<i data-lucide="plus" class="lucide-icon"></i> Noch einen erstellen'><i data-lucide="plus" class="lucide-icon"></i> {{ $t('Make another', 'Noch einen erstellen') }}</span>
            </button>
        </div>

        <div class="success-state" id="ctProblem" hidden>
            <div class="s-icon ct-problem-icon"><i data-lucide="image-off" class="lucide-icon"></i></div>
            <h3 data-en="No cartoon this time" data-de="Diesmal kein Cartoon">{{ $t('No cartoon this time', 'Diesmal kein Cartoon') }}</h3>
            <p id="ctProblemText"></p>
            <button class="btn-again" onclick="ctShowStart()"><span data-en="Try another photo" data-de="Anderes Foto versuchen">{{ $t('Try another photo', 'Anderes Foto versuchen') }}</span></button>
        </div>

        <div class="ct-mine" id="ctMine" @if ($myCartoons === []) hidden @endif>
            <div class="ct-mine-title" data-en="My cartoons" data-de="Meine Cartoons">{{ $t('My cartoons', 'Meine Cartoons') }}</div>
            <div class="ct-strip" id="ctStrip"></div>
        </div>
    </div>
</div>

<script>
    (() => {
        const STORE_URL = @json(route('cartoon.guest.store', $event->slug));
        const LIMIT_TEXT = {
            event_limit: ['All cartoons for this event have been made. Thanks for joining in!', 'Alle Cartoons für dieses Event wurden bereits erstellt. Danke fürs Mitmachen!'],
            guest_limit: ["You've made all your cartoons. Enjoy them!", 'Du hast alle deine Cartoons erstellt. Viel Spaß damit!'],
        };
        let cartoons = @json($myCartoons);
        let left = @json($cartoonsLeft);
        let limit = @json($cartoonLimit);
        let photo = null;
        let pickId = 0;
        let shownId = null;
        let pollTimer = null;

        const $ = id => document.getElementById(id);
        const pick = (en, de) => (typeof lang !== 'undefined' && lang === 'de') ? de : en;

        /** Sets text that follows the EN/DE switch. */
        function say(el, en, de) {
            el.dataset.en = en;
            el.dataset.de = de;
            el.textContent = pick(en, de);
        }

        function show(view) {
            ['ctStart', 'ctWaiting', 'ctResult', 'ctProblem'].forEach(id => $(id).hidden = id !== view);
            window.scrollTo(0, 0);
        }

        function renderLeft() {
            const form = $('ctForm');
            const limitBox = $('ctLimit');
            form.hidden = left === 0;
            limitBox.hidden = left !== 0;
            if (left === 0) {
                const [en, de] = LIMIT_TEXT[limit] || LIMIT_TEXT.guest_limit;
                say($('ctLimitText'), en, de);
            }
            say($('ctLeft'), left === 1 ? '1 cartoon left' : `${left} cartoons left`, left === 1 ? 'Noch 1 Cartoon' : `Noch ${left} Cartoons`);
            $('ctAgain').hidden = left === 0;
        }

        function renderStrip() {
            const strip = $('ctStrip');
            $('ctMine').hidden = cartoons.length === 0;
            strip.innerHTML = '';
            cartoons.forEach(cartoon => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'ct-thumb' + (cartoon.id === shownId ? ' active' : '');
                button.setAttribute('aria-label', pick('Open cartoon', 'Cartoon öffnen'));
                if (cartoon.status === 'done') {
                    const img = document.createElement('img');
                    img.src = cartoon.thumbnail_url;
                    img.alt = '';
                    img.loading = 'lazy';
                    button.appendChild(img);
                } else {
                    button.innerHTML = '<i data-lucide="loader-circle" class="lucide-icon lucide-spin"></i>';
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

        function open(cartoon) {
            shownId = cartoon.id;
            if (cartoon.status === 'done') {
                $('ctResultImg').src = cartoon.image_url;
                $('ctDownload').href = cartoon.download_url;
                show('ctResult');
            } else if (cartoon.status === 'failed') {
                say($('ctProblemText'), cartoon.error_en, cartoon.error_de);
                show('ctProblem');
            } else {
                renderWaiting(cartoon);
                show('ctWaiting');
                schedulePoll();
            }
            renderStrip();
        }

        function renderWaiting(cartoon) {
            const ahead = cartoon.ahead || 0;
            if (cartoon.drawing || ahead === 0) {
                say($('ctWaitText'), 'The artist is at work. This takes about a minute.', 'Der Zeichner ist am Werk. Das dauert etwa eine Minute.');
            } else {
                say($('ctWaitText'),
                    ahead === 1 ? '1 cartoon is ahead of yours.' : `${ahead} cartoons are ahead of yours.`,
                    ahead === 1 ? 'Vor deinem ist noch 1 Cartoon dran.' : `Vor deinem sind noch ${ahead} Cartoons dran.`);
            }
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
                    if (fresh.id === shownId && !$('ctWaiting').hidden) {
                        fresh.status === 'waiting' ? renderWaiting(fresh) : open(fresh);
                    }
                } catch {
                    // Try again on the next tick.
                }
            }
            renderLeft();
            schedulePoll();
        }

        window.ctShowStart = function () {
            photo = null;
            pickId++;
            $('ctInput').value = '';
            $('ctPreview').hidden = true;
            $('ctZone').style.display = '';
            $('ctBtn').disabled = true;
            renderLeft();
            show('ctStart');
        };

        window.ctOpen = function () {
            const waiting = cartoons.find(cartoon => cartoon.status === 'waiting');
            if (waiting) {
                open(waiting);
            }
        };

        $('ctInput').addEventListener('change', async event => {
            const file = event.target.files[0];
            if (!file) return;
            const id = ++pickId;
            photo = null;
            $('ctBtn').disabled = true;
            $('ctPreview').src = URL.createObjectURL(file);
            $('ctPreview').hidden = false;
            $('ctZone').style.display = 'none';
            const compressed = typeof compressPhoto === 'function' ? await compressPhoto(file) : file;
            if (id !== pickId) return;
            photo = compressed;
            $('ctBtn').disabled = false;
        });

        $('ctPreview').addEventListener('click', () => $('ctInput').click());

        window.ctSubmit = async function () {
            if (!photo || !checkGdpr('cartoon')) return;
            const button = $('ctBtn');
            button.disabled = true;
            const body = new FormData();
            body.append('photo', photo);
            body.append('consent', '1');
            try {
                const response = await fetch(STORE_URL, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json' },
                    body,
                });
                const data = await response.json().catch(() => ({}));
                if (response.ok && data.success) {
                    left = data.left;
                    limit = data.limit;
                    remember(data.cartoon);
                    open(data.cartoon);
                    return;
                }
                if (data.reason === 'event_limit' || data.reason === 'guest_limit') {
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
            button.disabled = !photo;
        };

        window.ctShare = async function () {
            const cartoon = cartoons.find(item => item.id === shownId);
            if (!cartoon?.download_url) return;
            try {
                const blob = await (await fetch(cartoon.download_url)).blob();
                const file = new File([blob], `cartoon-${cartoon.id}.jpg`, { type: blob.type || 'image/jpeg' });
                if (navigator.canShare?.({ files: [file] })) {
                    await navigator.share({ files: [file], title: @json($event->cartoon_title) });
                    return;
                }
            } catch (error) {
                if (error?.name === 'AbortError') return;
            }
            $('ctDownload').click();
        };

        document.addEventListener('DOMContentLoaded', () => {
            renderLeft();
            renderStrip();
            schedulePoll();
        });
    })();
</script>
