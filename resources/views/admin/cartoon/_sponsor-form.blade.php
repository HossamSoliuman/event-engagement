{{-- Add or edit a cartoon sponsor. $sponsor is null when adding. --}}
@php
    $ctFormId = $sponsor ? 'sponsor-' . $sponsor->id : 'sponsor-new';
    $ctFromOld = old('_form') === $ctFormId;
    $ctValue = fn (string $key, mixed $default) => $ctFromOld ? old($key, $default) : $default;
    $ctPlacements = (array) $ctValue('placements', $sponsor ? ($sponsor->isFrameOnly() ? [\App\Models\CartoonSponsor::FRAME_ONLY] : $sponsor->drawnPlacements()) : ['bib']);
    $ctRole = $ctValue('role', $sponsor->role ?? \App\Models\CartoonSponsor::ROLE_BOTH);
    $ctBrand = $ctValue('brand_color', $sponsor->brand_color ?? '');
    $ctInputId = fn (string $field) => "ct-{$ctFormId}-{$field}";
@endphp

<form method="POST" action="{{ $action }}" enctype="multipart/form-data">
    @csrf
    @if ($sponsor) @method('PUT') @endif
    <input type="hidden" name="_form" value="{{ $ctFormId }}">

    @if ($ctFromOld && $errors->any())
        <div class="alert alert-error mb-2">{{ $errors->first() }}</div>
    @endif

    <div class="form-row">
        <div class="form-group">
            <label class="form-label" for="{{ $ctInputId('name') }}">Name</label>
            <input type="text" class="form-control" name="name" id="{{ $ctInputId('name') }}" maxlength="100" required value="{{ $ctValue('name', $sponsor->name ?? '') }}">
        </div>
        <div class="form-group">
            <label class="form-label" for="{{ $ctInputId('logo') }}">Logo</label>
            <input type="file" class="form-control" name="logo" id="{{ $ctInputId('logo') }}" accept="image/png,image/jpeg,image/webp" @required(! $sponsor)>
            <div class="form-hint">Transparent PNG works best.</div>
        </div>
    </div>

    <div class="form-row">
        <div class="form-group">
            <label class="form-label" for="{{ $ctInputId('brand') }}">Brand colour</label>
            <div class="ct-color">
                <input type="color" data-ct-target="{{ $ctInputId('brand') }}" value="{{ $ctBrand ?: '#1f2937' }}" aria-label="Pick the brand colour">
                <input type="text" class="form-control" name="brand_color" id="{{ $ctInputId('brand') }}" maxlength="7" value="{{ $ctBrand }}" placeholder="From the logo">
            </div>
            <div class="form-hint">Leave empty to take it from the logo.</div>
        </div>
        <div class="form-group">
            <label class="form-label" for="{{ $ctInputId('share') }}">Share</label>
            <input type="number" class="form-control" name="share" id="{{ $ctInputId('share') }}" min="1" max="100" required value="{{ $ctValue('share', $sponsor->share ?? 1) }}">
            <div class="form-hint">How often this sponsor is the main sponsor, relative to the others.</div>
        </div>
    </div>

    <div class="form-group">
        <label class="form-label">Role</label>
        <div class="ct-radios">
            @foreach (\App\Models\CartoonSponsor::ROLES as $role => $roleName)
                <label class="ct-check">
                    <input type="radio" name="role" value="{{ $role }}" @checked($ctRole === $role)>
                    {{ $roleName }}
                </label>
            @endforeach
        </div>
    </div>

    <div class="form-group">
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

    <label class="form-check mb-3">
        <input type="checkbox" name="is_active" value="1" @checked($ctValue('is_active', $sponsor->is_active ?? true))>
        Active
    </label>

    <div style="display:flex;gap:8px">
        <button class="btn btn-primary btn-sm"><i data-lucide="{{ $sponsor ? 'save' : 'plus' }}" class="lucide-icon"></i> {{ $sponsor ? 'Save' : 'Add Sponsor' }}</button>
        @if ($sponsor)
            <button type="button" class="btn btn-ghost btn-sm" onclick="ctToggleEdit({{ $sponsor->id }})">Cancel</button>
        @endif
    </div>
</form>
