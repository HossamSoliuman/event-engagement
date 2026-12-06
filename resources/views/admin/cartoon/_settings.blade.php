@php
    $ctSettings = fn (string $key) => old($key, $config[$key]);
    $ctSports = (array) old('sports', $config['sports']);
    $ctStyles = (array) old('styles', $config['styles']);
@endphp

<div class="card mb-3 ct-section" id="ct-settings">
    <div class="card-header"><h3><i data-lucide="sliders-horizontal" class="lucide-icon"></i> Settings</h3></div>
    <div class="card-body">
        <form method="POST" action="{{ route('admin.cartoon.settings', $event) }}">
            @csrf @method('PUT')

            <div class="form-group">
                <label class="form-label">Sports</label>
                <div class="ct-checks">
                    @foreach (config('cartoon.sports') as $sport => $sportName)
                        <label class="ct-check">
                            <input type="checkbox" name="sports[]" value="{{ $sport }}" @checked(in_array($sport, $ctSports, true))>
                            {{ $sportName }}
                        </label>
                    @endforeach
                </div>
                @error('sports') <div class="form-hint" style="color:#f87171">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label class="form-label">Styles</label>
                <div class="ct-checks">
                    @foreach (config('cartoon.styles') as $style => $styleConfig)
                        <label class="ct-check">
                            <input type="checkbox" name="styles[]" value="{{ $style }}" @checked(in_array($style, $ctStyles, true))>
                            {{ $styleConfig['name'] }}
                        </label>
                    @endforeach
                </div>
                @error('styles') <div class="form-hint" style="color:#f87171">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <div class="ct-switch">
                    <span>Sponsor frame</span>
                    <label class="toggle"><input type="checkbox" name="frame_enabled" value="1" @checked($ctSettings('frame_enabled'))><span class="toggle-slider"></span></label>
                </div>
                <div class="ct-switch">
                    <span>Co-sponsor logo in the frame</span>
                    <label class="toggle"><input type="checkbox" name="co_sponsor_enabled" value="1" @checked($ctSettings('co_sponsor_enabled'))><span class="toggle-slider"></span></label>
                </div>
                <div class="ct-switch">
                    <span>Speech bubbles</span>
                    <label class="toggle"><input type="checkbox" name="bubbles_enabled" value="1" @checked($ctSettings('bubbles_enabled'))><span class="toggle-slider"></span></label>
                </div>
                <div class="ct-switch">
                    <span>Send finished cartoons to the Foto Queue</span>
                    <label class="toggle"><input type="checkbox" name="send_to_foto_queue" value="1" @checked($ctSettings('send_to_foto_queue'))><span class="toggle-slider"></span></label>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="ctFrameSource">Frame colour</label>
                    <select class="form-control" name="frame_color_source" id="ctFrameSource">
                        @foreach (['sponsor' => "Main sponsor's colour", 'event' => 'Event primary colour', 'custom' => 'Custom colour'] as $source => $sourceName)
                            <option value="{{ $source }}" @selected($ctSettings('frame_color_source') === $source)>{{ $sourceName }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="ctFrameColor">Custom colour</label>
                    <div class="ct-color">
                        <input type="color" data-ct-target="ctFrameColor" value="{{ $ctSettings('frame_color') }}" aria-label="Pick the custom frame colour">
                        <input type="text" class="form-control" name="frame_color" id="ctFrameColor" maxlength="7" value="{{ $ctSettings('frame_color') }}">
                    </div>
                    @error('frame_color') <div class="form-hint" style="color:#f87171">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="ctGuestLimit">Cartoons per guest</label>
                    <input type="number" class="form-control" name="per_guest_limit" id="ctGuestLimit" min="1" max="50" value="{{ $ctSettings('per_guest_limit') }}">
                    @error('per_guest_limit') <div class="form-hint" style="color:#f87171">{{ $message }}</div> @enderror
                </div>
                <div class="form-group">
                    <label class="form-label" for="ctEventLimit">Cartoons for the event</label>
                    <input type="number" class="form-control" name="event_limit" id="ctEventLimit" min="1" max="100000" value="{{ $ctSettings('event_limit') }}" placeholder="No cap">
                    @error('event_limit') <div class="form-hint" style="color:#f87171">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="ctConsentEn">Consent text (English)</label>
                <textarea class="form-control" name="consent_text_en" id="ctConsentEn" rows="2" maxlength="500">{{ $ctSettings('consent_text_en') }}</textarea>
                @error('consent_text_en') <div class="form-hint" style="color:#f87171">{{ $message }}</div> @enderror
            </div>
            <div class="form-group">
                <label class="form-label" for="ctConsentDe">Consent text (German)</label>
                <textarea class="form-control" name="consent_text_de" id="ctConsentDe" rows="2" maxlength="500">{{ $ctSettings('consent_text_de') }}</textarea>
                @error('consent_text_de') <div class="form-hint" style="color:#f87171">{{ $message }}</div> @enderror
            </div>

            <button class="btn btn-primary"><i data-lucide="save" class="lucide-icon"></i> Save Settings</button>
        </form>
    </div>
</div>
