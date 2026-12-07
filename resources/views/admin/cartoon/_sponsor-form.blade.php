{{-- Add or edit a cartoon sponsor, in its own dialog. $sponsor is null when adding. --}}
@php
    $ctFormId = $sponsor ? 'sponsor-' . $sponsor->id : 'sponsor-new';
    $ctFromOld = old('_form') === $ctFormId;
    $ctValue = fn (string $key, mixed $default) => $ctFromOld ? old($key, $default) : $default;
    $ctPlacements = (array) $ctValue('placements', $sponsor ? ($sponsor->isFrameOnly() ? [\App\Models\CartoonSponsor::FRAME_ONLY] : $sponsor->drawnPlacements()) : ['bib']);
    $ctRole = $ctValue('role', $sponsor->role ?? \App\Models\CartoonSponsor::ROLE_BOTH);
    $ctBrand = $ctValue('brand_color', $sponsor->brand_color ?? '');
    $ctInputId = fn (string $field) => "ct-{$ctFormId}-{$field}";
@endphp

<dialog class="ct-modal" id="ct-dialog-{{ $ctFormId }}" aria-labelledby="{{ $ctInputId('title') }}" @if ($ctFromOld) data-ct-autoopen @endif>
    <form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="ct-modal-form">
        @csrf
        @if ($sponsor) @method('PUT') @endif
        <input type="hidden" name="_form" value="{{ $ctFormId }}">

        <div class="ct-modal-head">
            <h2 id="{{ $ctInputId('title') }}">{{ $sponsor ? 'Edit ' . $sponsor->name : 'Add Sponsor' }}</h2>
            <button type="button" class="ct-modal-close" data-ct-close aria-label="Close"><i data-lucide="x" class="lucide-icon"></i></button>
        </div>

        <div class="ct-modal-body">
            @if ($ctFromOld && $errors->any())
                <div class="alert alert-error mb-2">{{ $errors->first() }}</div>
            @endif

            <div class="form-group">
                <label class="form-label" for="{{ $ctInputId('name') }}">Name</label>
                <input type="text" class="form-control" name="name" id="{{ $ctInputId('name') }}" maxlength="100" required value="{{ $ctValue('name', $sponsor->name ?? '') }}">
            </div>

            <div class="form-group">
                <label class="form-label">Logo</label>
                @include('admin.events._image-upload', [
                    'name' => 'logo',
                    'current' => $sponsor?->logo_url,
                    'accept' => 'image/png,image/jpeg,image/webp',
                    'hint' => 'Transparent PNG works best',
                    'resize' => '1600x1600',
                    'maxKb' => 5120,
                    'ratio' => '3 / 2',
                    'thumb' => 84,
                    'inputAttrs' => $sponsor ? '' : 'required',
                    'errors' => $ctFromOld ? $errors : new \Illuminate\Support\ViewErrorBag(),
                ])
            </div>

            <div class="form-group">
                <label class="form-label">Role</label>
                <div class="ct-segment">
                    @foreach (\App\Models\CartoonSponsor::ROLES as $role => $roleName)
                        <label>
                            <input type="radio" name="role" value="{{ $role }}" data-ct-role @checked($ctRole === $role)>
                            <span>{{ $roleName }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="form-group" data-ct-placement-group @if ($ctRole === \App\Models\CartoonSponsor::ROLE_CO) hidden @endif>
                <label class="form-label">Logo in the picture</label>
                <div class="ct-checks" data-ct-placements>
                    @foreach (config('cartoon.placements') as $placement => $placementConfig)
                        <label class="ct-check">
                            <input type="checkbox" name="placements[]" value="{{ $placement }}" @checked(in_array($placement, $ctPlacements, true))>
                            {{ $placementConfig['name'] }}
                        </label>
                    @endforeach
                    <label class="ct-check">
                        <input type="checkbox" name="placements[]" value="{{ \App\Models\CartoonSponsor::FRAME_ONLY }}" data-ct-frame-only @checked(in_array(\App\Models\CartoonSponsor::FRAME_ONLY, $ctPlacements, true))>
                        Frame only
                    </label>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="{{ $ctInputId('brand') }}">Brand colour</label>
                    <div class="ct-color">
                        <input type="color" data-ct-target="{{ $ctInputId('brand') }}" value="{{ $ctBrand ?: '#1f2937' }}" aria-label="Pick the brand colour">
                        <input type="text" class="form-control" name="brand_color" id="{{ $ctInputId('brand') }}" maxlength="7" value="{{ $ctBrand }}" placeholder="From the logo">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="{{ $ctInputId('share') }}">Share</label>
                    <input type="number" class="form-control" name="share" id="{{ $ctInputId('share') }}" min="1" max="100" required value="{{ $ctValue('share', $sponsor->share ?? 1) }}">
                    <div class="form-hint">Higher is picked more often.</div>
                </div>
            </div>

            <label class="ct-switch">
                <span>Active</span>
                <span class="toggle"><input type="checkbox" name="is_active" value="1" @checked($ctValue('is_active', $sponsor->is_active ?? true))><span class="toggle-slider"></span></span>
            </label>
        </div>

        <div class="ct-modal-foot">
            <button type="button" class="btn btn-ghost" data-ct-close>Cancel</button>
            <button type="submit" class="btn btn-primary"><i data-lucide="{{ $sponsor ? 'save' : 'plus' }}" class="lucide-icon"></i> {{ $sponsor ? 'Save' : 'Add Sponsor' }}</button>
        </div>
    </form>
</dialog>
