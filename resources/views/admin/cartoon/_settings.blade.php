@php
    $ctSettings = fn (string $key) => old($key, $config[$key]);
    $ctSports = (array) old('sports', $config['sports']);
    $ctStyles = (array) old('styles', $config['styles']);
    $ctFrameOn = (bool) $ctSettings('frame_enabled');
    $ctFrameSource = $ctSettings('frame_color_source');
    $ctSample = fn (string $style) => asset("images/cartoon/{$style}.jpg");
    $ctSportSamples = ['alpine' => ['3d', 'claymation', 'caricature'], 'biathlon' => ['comic', 'retro_poster', 'paper_cut']];

    $ctMain = $sponsors->first(fn ($sponsor) => $sponsor->is_active && $sponsor->canBeMain());
    $ctCo = $sponsors->first(fn ($sponsor) => $sponsor->is_active && $sponsor->canBeCo() && $sponsor->id !== $ctMain?->id);
    $ctFrameColors = $event->cartoonFrameColors($ctMain);
    $ctTopLogo = $ctMain?->processed_logo_url
        ? ['url' => $ctMain->processed_logo_url, 'card' => $ctMain->card_color ?: '#ffffff', 'name' => $ctMain->name]
        : ($event->logo_url && ! str_ends_with(strtolower((string) $event->logo_path), '.svg') ? ['url' => $event->logo_url, 'card' => '#ffffff', 'name' => $event->name] : null);
    $ctCoLogo = $ctCo?->processed_logo_url ? ['url' => $ctCo->processed_logo_url, 'card' => $ctCo->card_color ?: '#ffffff', 'name' => $ctCo->name] : null;
    $ctCostPerCartoon = $spend['cost'] !== null && $spend['images'] > 0 ? $spend['cost'] / $spend['images'] : null;
@endphp

<form method="POST" action="{{ route('admin.cartoon.settings', $event) }}" class="ct-section ct-settings" id="ct-settings" data-ct-settings @if (old('_form') === 'settings') data-ct-start-dirty @endif>
    @csrf @method('PUT')
    <input type="hidden" name="_form" value="settings">

    <div class="ct-settings-grid">
        <div class="ct-stack">
            <div class="card">
                <div class="card-header"><h3><i data-lucide="mountain-snow" class="lucide-icon"></i> Sports</h3></div>
                <div class="card-body">
                    <div class="ct-picks ct-picks-wide">
                        @foreach (config('cartoon.sports') as $sport => $sportName)
                            <label class="ct-pick">
                                <input type="checkbox" name="sports[]" value="{{ $sport }}" @checked(in_array($sport, $ctSports, true))>
                                <span class="ct-pick-strip">
                                    @foreach ($ctSportSamples[$sport] ?? ['caricature'] as $ctSportStyle)
                                        <img src="{{ $ctSample($ctSportStyle) }}" alt="" loading="lazy">
                                    @endforeach
                                </span>
                                <span class="ct-pick-name">{{ $sportName }}</span>
                                <span class="ct-pick-mark" aria-hidden="true"><i data-lucide="check" class="lucide-icon"></i></span>
                            </label>
                        @endforeach
                    </div>
                    @error('sports') <div class="form-hint ct-error">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3><i data-lucide="palette" class="lucide-icon"></i> Styles</h3>
                    <div class="ct-bulk">
                        <button type="button" data-ct-check-all="styles[]">All</button>
                        <button type="button" data-ct-check-none="styles[]">None</button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="ct-picks">
                        @foreach (config('cartoon.styles') as $style => $styleConfig)
                            <label class="ct-pick">
                                <input type="checkbox" name="styles[]" value="{{ $style }}" @checked(in_array($style, $ctStyles, true))>
                                <img src="{{ $ctSample($style) }}" alt="" loading="lazy">
                                <span class="ct-pick-name">{{ $styleConfig['name'] }}</span>
                                <span class="ct-pick-mark" aria-hidden="true"><i data-lucide="check" class="lucide-icon"></i></span>
                            </label>
                        @endforeach
                    </div>
                    @error('styles') <div class="form-hint ct-error">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3><i data-lucide="file-check-2" class="lucide-icon"></i> Consent Text</h3></div>
                <div class="card-body">
                    <div class="ct-consent">
                        <div class="ct-consent-fields">
                            <div class="form-group">
                                <label class="form-label" for="ctConsentEn">English</label>
                                <textarea class="form-control" name="consent_text_en" id="ctConsentEn" rows="3" maxlength="500" data-ct-consent="en">{{ $ctSettings('consent_text_en') }}</textarea>
                                @error('consent_text_en') <div class="form-hint ct-error">{{ $message }}</div> @enderror
                            </div>
                            <div class="form-group mb-0">
                                <label class="form-label" for="ctConsentDe">German</label>
                                <textarea class="form-control" name="consent_text_de" id="ctConsentDe" rows="3" maxlength="500" data-ct-consent="de">{{ $ctSettings('consent_text_de') }}</textarea>
                                @error('consent_text_de') <div class="form-hint ct-error">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <div class="ct-phone" data-ct-phone data-lang="en" style="--ct-guest: {{ $ctFrameColors['event'] }}; --ct-guest-ink: {{ $event->readableInk($ctFrameColors['event']) }}">
                            <div class="ct-phone-lang" role="group" aria-label="Preview language">
                                <button type="button" class="active" data-ct-phone-lang="en">EN</button>
                                <button type="button" data-ct-phone-lang="de">DE</button>
                            </div>
                            <div class="ct-phone-screen" aria-hidden="true">
                                <div class="ct-phone-zone">
                                    <i data-lucide="scan-face" class="lucide-icon"></i>
                                    <strong data-en="Tap to take a selfie" data-de="Selfie aufnehmen">Tap to take a selfie</strong>
                                </div>
                                <div class="ct-phone-consent">
                                    <span class="ct-phone-box"><i data-lucide="check" class="lucide-icon"></i></span>
                                    <span><span data-ct-consent-text>{{ $ctSettings('consent_text_en') }}</span> <u data-en="Privacy Policy" data-de="Datenschutzerklärung">Privacy Policy</u></span>
                                </div>
                                <div class="ct-phone-btn">
                                    <i data-lucide="wand-sparkles" class="lucide-icon"></i>
                                    <span data-en="Create my cartoon" data-de="Cartoon erstellen">Create my cartoon</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="ct-stack">
            <div class="card">
                <div class="card-header"><h3><i data-lucide="frame" class="lucide-icon"></i> Frame</h3></div>
                <div class="card-body">
                    <div class="ct-frame">
                        <div class="ct-fp {{ $ctFrameOn ? '' : 'is-bare' }}" data-ct-frame-preview
                            data-color-sponsor="{{ $ctFrameColors['sponsor'] }}" data-color-event="{{ $ctFrameColors['event'] }}"
                            style="--ct-frame: {{ $ctFrameColors[$ctFrameSource] ?? $ctFrameColors['sponsor'] }}" aria-hidden="true">
                            <div class="ct-fp-band ct-fp-top">
                                @if ($ctTopLogo)
                                    <span class="ct-fp-logo" style="background:{{ $ctTopLogo['card'] }}"><img src="{{ $ctTopLogo['url'] }}" alt=""></span>
                                @else
                                    <span class="ct-fp-logo ct-fp-logo-empty">Sponsor logo</span>
                                @endif
                            </div>
                            <img class="ct-fp-art" src="{{ $ctSample('caricature') }}" alt="">
                            <div class="ct-fp-band ct-fp-bottom">
                                <span data-ct-fp-co @unless ($ctSettings('co_sponsor_enabled')) hidden @endunless>
                                    @if ($ctCoLogo)
                                        <span class="ct-fp-logo ct-fp-logo-sm" style="background:{{ $ctCoLogo['card'] }}"><img src="{{ $ctCoLogo['url'] }}" alt=""></span>
                                    @else
                                        <span class="ct-fp-logo ct-fp-logo-sm ct-fp-logo-empty">Co-sponsor</span>
                                    @endif
                                </span>
                            </div>
                        </div>

                        <div class="ct-frame-controls">
                            <label class="ct-switch">
                                <span>Sponsor frame</span>
                                <span class="toggle"><input type="checkbox" name="frame_enabled" value="1" data-ct-frame-toggle @checked($ctFrameOn)><span class="toggle-slider"></span></span>
                            </label>

                            <div class="ct-frame-options" data-ct-frame-options @unless ($ctFrameOn) hidden @endunless>
                                <div class="form-group">
                                    <label class="form-label">Frame colour</label>
                                    <div class="ct-segment">
                                        @foreach (['sponsor' => 'Main sponsor', 'event' => 'Event colour', 'custom' => 'Custom'] as $source => $sourceName)
                                            <label>
                                                <input type="radio" name="frame_color_source" value="{{ $source }}" data-ct-frame-source @checked($ctFrameSource === $source)>
                                                <span>{{ $sourceName }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>

                                <div class="form-group" data-ct-custom-color @if ($ctFrameSource !== 'custom') hidden @endif>
                                    <label class="form-label" for="ctFrameColor">Custom colour</label>
                                    <div class="ct-color">
                                        <input type="color" data-ct-target="ctFrameColor" value="{{ $ctSettings('frame_color') }}" aria-label="Pick the custom frame colour">
                                        <input type="text" class="form-control" name="frame_color" id="ctFrameColor" maxlength="7" value="{{ $ctSettings('frame_color') }}">
                                    </div>
                                    @error('frame_color') <div class="form-hint ct-error">{{ $message }}</div> @enderror
                                </div>

                                <label class="ct-switch">
                                    <span>Co-sponsor logo in the frame</span>
                                    <span class="toggle"><input type="checkbox" name="co_sponsor_enabled" value="1" data-ct-co-toggle @checked($ctSettings('co_sponsor_enabled'))><span class="toggle-slider"></span></span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3><i data-lucide="message-circle" class="lucide-icon"></i> Extras</h3></div>
                <div class="card-body">
                    <div class="ct-extra">
                        <div class="ct-bubble-art {{ $ctSettings('bubbles_enabled') ? '' : 'is-off' }}" data-ct-bubble-preview aria-hidden="true">
                            <img src="{{ $ctSample('claymation') }}" alt="" loading="lazy">
                            <span class="ct-bubble">Let's go!</span>
                        </div>
                        <label class="ct-switch">
                            <span>Speech bubbles</span>
                            <span class="toggle"><input type="checkbox" name="bubbles_enabled" value="1" data-ct-bubble-toggle @checked($ctSettings('bubbles_enabled'))><span class="toggle-slider"></span></span>
                        </label>
                    </div>

                    <div class="ct-extra ct-extra-flow">
                        <label class="ct-switch">
                            <span>Send finished cartoons to the Foto Queue</span>
                            <span class="toggle"><input type="checkbox" name="send_to_foto_queue" value="1" data-ct-queue-toggle @checked($ctSettings('send_to_foto_queue'))><span class="toggle-slider"></span></span>
                        </label>
                        <div class="ct-flow {{ $ctSettings('send_to_foto_queue') ? '' : 'is-off' }}" data-ct-flow aria-hidden="true">
                            <span class="ct-flow-step is-on"><i data-lucide="sparkles" class="lucide-icon"></i> Cartoon</span>
                            <i data-lucide="chevron-right" class="lucide-icon ct-flow-arrow"></i>
                            <span class="ct-flow-step"><i data-lucide="camera" class="lucide-icon"></i> Foto Queue</span>
                            <i data-lucide="chevron-right" class="lucide-icon ct-flow-arrow"></i>
                            <span class="ct-flow-step"><i data-lucide="monitor-play" class="lucide-icon"></i> Vidiwall</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3><i data-lucide="gauge" class="lucide-icon"></i> Limits</h3></div>
                <div class="card-body">
                    <div class="form-row-3">
                        <div class="form-group mb-0">
                            <label class="form-label" for="ctGuestLimit">Per guest</label>
                            <input type="number" class="form-control" name="per_guest_limit" id="ctGuestLimit" min="1" max="50" value="{{ $ctSettings('per_guest_limit') }}">
                            @error('per_guest_limit') <div class="form-hint ct-error">{{ $message }}</div> @enderror
                        </div>
                        <div class="form-group mb-0">
                            <label class="form-label" for="ctEventLimit">Whole event</label>
                            <input type="number" class="form-control" name="event_limit" id="ctEventLimit" min="1" max="100000" value="{{ $ctSettings('event_limit') }}" required>
                            @error('event_limit') <div class="form-hint ct-error">{{ $message }}</div> @enderror
                        </div>
                        <div class="form-group mb-0">
                            <label class="form-label" for="ctHourlyLimit">Per hour</label>
                            <input type="number" class="form-control" name="hourly_limit" id="ctHourlyLimit" min="1" max="10000" value="{{ $ctSettings('hourly_limit') }}" required>
                            @error('hourly_limit') <div class="form-hint ct-error">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="ct-limits" data-ct-limits @if ($ctCostPerCartoon !== null) data-cost="{{ $ctCostPerCartoon }}" @endif>
                        <div class="ct-limit-row">
                            <i data-lucide="user" class="lucide-icon"></i>
                            <span data-ct-limit-guest></span>
                            <span class="ct-limit-dots" data-ct-limit-dots aria-hidden="true"></span>
                        </div>
                        <div class="ct-limit-row">
                            <i data-lucide="users" class="lucide-icon"></i>
                            <span data-ct-limit-event></span>
                        </div>
                        <div class="ct-limit-row">
                            <i data-lucide="clock" class="lucide-icon"></i>
                            <span data-ct-limit-hourly></span>
                        </div>
                        @if ($ctCostPerCartoon !== null)
                            <div class="ct-limit-row">
                                <i data-lucide="coins" class="lucide-icon"></i>
                                <span data-ct-limit-cost></span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="ct-savebar">
        <span class="ct-savebar-state" data-ct-dirty-note hidden><i data-lucide="circle-dot" class="lucide-icon"></i> Unsaved changes</span>
        <button type="submit" class="btn btn-primary"><i data-lucide="save" class="lucide-icon"></i> Save Settings</button>
    </div>
</form>
