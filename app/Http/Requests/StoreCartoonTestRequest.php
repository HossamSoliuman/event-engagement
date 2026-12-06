<?php

namespace App\Http\Requests;

use App\Models\Cartoon;
use App\Models\CartoonSponsor;
use App\Models\Event;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreCartoonTestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Event $event */
        $event = $this->route('event');

        return [
            'photo' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:10240'],
            'main_sponsor_id' => ['nullable', 'integer', Rule::exists('cartoon_sponsors', 'id')->where('event_id', $event->id)],
            'placement' => ['nullable', 'string', Rule::in([...array_keys(config('cartoon.placements')), CartoonSponsor::FRAME_ONLY])],
            'style' => ['nullable', 'string', Rule::in(array_keys(config('cartoon.styles')))],
            'scene' => ['nullable', 'string', Rule::in(array_keys(Cartoon::sceneCatalog()))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'photo.required' => 'Choose a sample photo.',
            'photo.image' => 'The sample must be a photo.',
            'photo.mimes' => 'Upload the photo as JPG, PNG or WEBP.',
            'photo.max' => 'The photo can be 10 MB at most.',
            'main_sponsor_id.exists' => 'That sponsor no longer exists. Reload the page.',
            'placement.in' => 'That logo placement is unknown.',
            'style.in' => 'That style is unknown.',
            'scene.in' => 'That scene is unknown.',
        ];
    }

    /**
     * A chosen scene must be able to show a chosen placement.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $scene = Cartoon::sceneCatalog()[$this->input('scene')] ?? null;
            $placement = $this->input('placement');

            if ($scene && filled($placement) && $placement !== CartoonSponsor::FRAME_ONLY && ! in_array($placement, $scene['placements'], true)) {
                $validator->errors()->add('placement', "The {$scene['name']} scene can't show the logo there. Pick another placement or leave it on automatic.");
            }
        });
    }

    /**
     * The admin's fixed choices; empty ones are left to the automatic pick.
     *
     * @return array{main_sponsor_id: int|null, placement: string|null, style: string|null, scene: string|null}
     */
    public function choice(): array
    {
        return [
            'main_sponsor_id' => $this->filled('main_sponsor_id') ? $this->integer('main_sponsor_id') : null,
            'placement' => $this->input('placement') ?: null,
            'style' => $this->input('style') ?: null,
            'scene' => $this->input('scene') ?: null,
        ];
    }
}
