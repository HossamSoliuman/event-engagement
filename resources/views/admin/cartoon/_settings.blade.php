@php
    $ctSettings = fn (string $key) => old($key, $config[$key]);
    $ctSports = (array) old('sports', $config['sports']);
    $ctStyles = (array) old('styles', $config['styles']);
    $ctFrameOn = (bool) $ctSettings('frame_enabled');
    $ctFrameSource = $ctSettings('frame_color_source');
@endphp

<form method="POST" action="{{ route('admin.cartoon.settings', $event) }}" class="ct-section ct-settings" id="ct-settings" data-ct-settings @if (old('_form') === 'settings') data-ct-start-dirty @endif>
    @csrf @method('PUT')
    <input type="hidden" name="_form" value="settings">

    <div class="ct-settings-grid">
        <div class="ct-stack">
            <div class="card">
                <div class="card-header"><h3><i data-lucide="mountain-snow" class="lucide-icon"></i> Sports</h3></div>
                <div class="card-body">
                    <div class="ct-checks">
                        @foreach (config('cartoon.sports') as $sport => $sportName)
                            <label class="ct-check">
                                <input type="checkbox" name="sports[]" value="{{ $sport }}" @checked(in_array($sport, $ctSports, true))>
                                {{ $sportName }}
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
                    <div class="ct-checks">
                        @foreach (config('cartoon.styles') as $style => $styleConfig)
                            <label class="ct-check">
                                <input type="checkbox" name="styles[]" value="{{ $style }}" @checked(in_array($style, $ctStyles, true))>
                                {{ $styleConfig['name'] }}
                            </label>
                        @endforeach
                    </div>
                    @error('styles') <div class="form-hint ct-error">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3><i data-lucide="file-check-2" class="lucide-icon"></i> Consent Text</h3></div>
                <div class="card-body">
                    <div class="form-row">
                        <div class="form-group mb-0">
                            <label class="form-label" for="ctConsentEn">English</label>
                            <textarea class="form-control" name="consent_text_en" id="ctConsentEn" rows="3" maxlength="500">{{ $ctSettings('consent_text_en') }}</textarea>
                            @error('consent_text_en') <div class="form-hint ct-error">{{ $message }}</div> @enderror
                        </div>
                        <div class="form-group mb-0">
                            <label class="form-label" for="ctConsentDe">German</label>
                            <textarea class="form-control" name="consent_text_de" id="ctConsentDe" rows="3" maxlength="500">{{ $ctSettings('consent_text_de') }}</textarea>
                            @error('consent_text_de') <div class="form-hint ct-error">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="ct-stack">
            <div class="card">
                <div class="card-header"><h3><i data-lucide="frame" class="lucide-icon"></i> Frame</h3></div>
                <div class="card-body">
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
                            <span class="toggle"><input type="checkbox" name="co_sponsor_enabled" value="1" @checked($ctSettings('co_sponsor_enabled'))><span class="toggle-slider"></span></span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3><i data-lucide="message-circle" class="lucide-icon"></i> Extras</h3></div>
                <div class="card-body">
                    <label class="ct-switch">
                        <span>Speech bubbles</span>
                        <span class="toggle"><input type="checkbox" name="bubbles_enabled" value="1" @checked($ctSettings('bubbles_enabled'))><span class="toggle-slider"></span></span>
                    </label>
                    <label class="ct-switch">
                        <span>Send finished cartoons to the Foto Queue</span>
                        <span class="toggle"><input type="checkbox" name="send_to_foto_queue" value="1" @checked($ctSettings('send_to_foto_queue'))><span class="toggle-slider"></span></span>
                    </label>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3><i data-lucide="gauge" class="lucide-icon"></i> Limits</h3></div>
                <div class="card-body">
                    <div class="form-row">
                        <div class="form-group mb-0">
                            <label class="form-label" for="ctGuestLimit">Per guest</label>
                            <input type="number" class="form-control" name="per_guest_limit" id="ctGuestLimit" min="1" max="50" value="{{ $ctSettings('per_guest_limit') }}">
                            @error('per_guest_limit') <div class="form-hint ct-error">{{ $message }}</div> @enderror
                        </div>
                        <div class="form-group mb-0">
                            <label class="form-label" for="ctEventLimit">Whole event</label>
                            <input type="number" class="form-control" name="event_limit" id="ctEventLimit" min="1" max="100000" value="{{ $ctSettings('event_limit') }}" placeholder="No cap">
                            @error('event_limit') <div class="form-hint ct-error">{{ $message }}</div> @enderror
                        </div>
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
