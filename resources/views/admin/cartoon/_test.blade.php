@php $ctTestOld = old('_form') === 'test'; @endphp

<div class="card mb-3 ct-section" id="ct-test">
    <div class="card-header"><h3><i data-lucide="flask-conical" class="lucide-icon"></i> Test</h3></div>
    <div class="card-body">
        <form method="POST" action="{{ route('admin.cartoon.tests.store', $event) }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="_form" value="test">

            @if ($ctTestOld && $errors->any())
                <div class="alert alert-error mb-2">{{ $errors->first() }}</div>
            @endif

            <div class="form-group">
                <label class="form-label" for="ctTestPhoto">Sample photo</label>
                <input type="file" class="form-control" name="photo" id="ctTestPhoto" accept="image/jpeg,image/png,image/webp" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="ctTestSponsor">Main sponsor</label>
                    <select class="form-control" name="main_sponsor_id" id="ctTestSponsor">
                        <option value="">Automatic</option>
                        @foreach ($sponsors as $sponsor)
                            <option value="{{ $sponsor->id }}" @selected($ctTestOld && (int) old('main_sponsor_id') === $sponsor->id)>{{ $sponsor->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="ctTestPlacement">Logo placement</label>
                    <select class="form-control" name="placement" id="ctTestPlacement">
                        <option value="">Automatic</option>
                        @foreach (config('cartoon.placements') as $placement => $placementConfig)
                            <option value="{{ $placement }}" @selected($ctTestOld && old('placement') === $placement)>{{ $placementConfig['name'] }}</option>
                        @endforeach
                        <option value="{{ \App\Models\CartoonSponsor::FRAME_ONLY }}" @selected($ctTestOld && old('placement') === \App\Models\CartoonSponsor::FRAME_ONLY)>Frame only</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="ctTestStyle">Style</label>
                    <select class="form-control" name="style" id="ctTestStyle">
                        <option value="">Automatic</option>
                        @foreach (config('cartoon.styles') as $style => $styleConfig)
                            <option value="{{ $style }}" @selected($ctTestOld && old('style') === $style)>{{ $styleConfig['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="ctTestScene">Scene</label>
                    <select class="form-control" name="scene" id="ctTestScene">
                        <option value="">Automatic</option>
                        @foreach (config('cartoon.scenes') as $sport => $scenes)
                            <optgroup label="{{ config("cartoon.sports.{$sport}") }}">
                                @foreach ($scenes as $scene => $sceneConfig)
                                    <option value="{{ $scene }}" @selected($ctTestOld && old('scene') === $scene)>{{ $sceneConfig['name'] }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
            </div>

            <button class="btn btn-primary" @disabled(! $hasApiKey)><i data-lucide="wand-sparkles" class="lucide-icon"></i> Generate Test</button>
            <div class="form-hint">Each test is one paid AI call.</div>
        </form>
    </div>

    @if ($tests->isNotEmpty())
        <div class="card-body" style="border-top:1px solid var(--border)">
            <div class="ct-grid">
                @foreach ($tests as $cartoon)
                    @include('admin.cartoon._card', ['cartoon' => $cartoon, 'actions' => $cartoonActions])
                @endforeach
            </div>
        </div>
    @endif
</div>
