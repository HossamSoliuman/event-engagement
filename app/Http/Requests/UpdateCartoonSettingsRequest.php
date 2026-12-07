<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCartoonSettingsRequest extends FormRequest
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
        return [
            'sports' => ['required', 'array', 'min:1'],
            'sports.*' => ['string', Rule::in(array_keys(config('cartoon.sports')))],
            'styles' => ['required', 'array', 'min:1'],
            'styles.*' => ['string', Rule::in(array_keys(config('cartoon.styles')))],
            'frame_enabled' => ['nullable', 'boolean'],
            'frame_color_source' => ['required', Rule::in(['sponsor', 'event', 'custom'])],
            'frame_color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'co_sponsor_enabled' => ['nullable', 'boolean'],
            'bubbles_enabled' => ['nullable', 'boolean'],
            'per_guest_limit' => ['required', 'integer', 'min:1', 'max:50'],
            'event_limit' => ['required', 'integer', 'min:1', 'max:100000'],
            'hourly_limit' => ['required', 'integer', 'min:1', 'max:10000'],
            'send_to_foto_queue' => ['nullable', 'boolean'],
            'consent_text_en' => ['required', 'string', 'max:500'],
            'consent_text_de' => ['required', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sports.required' => 'Pick at least one sport.',
            'sports.min' => 'Pick at least one sport.',
            'sports.*.in' => 'One of the sports is unknown.',
            'styles.required' => 'Pick at least one style.',
            'styles.min' => 'Pick at least one style.',
            'styles.*.in' => 'One of the styles is unknown.',
            'frame_color_source.in' => 'Choose where the frame colour comes from.',
            'frame_color.regex' => 'The frame colour must be a hex colour like #10222E.',
            'per_guest_limit.min' => 'Each guest needs at least one cartoon.',
            'per_guest_limit.max' => 'Each guest can make 50 cartoons at most.',
            'event_limit.required' => 'Set how many cartoons the whole event can make.',
            'event_limit.min' => 'The event cap must be at least 1.',
            'event_limit.max' => 'The event cap can be 100,000 at most.',
            'hourly_limit.required' => 'Set how many cartoons the event can make per hour.',
            'hourly_limit.min' => 'The hourly cap must be at least 1.',
            'hourly_limit.max' => 'The hourly cap can be 10,000 at most.',
            'consent_text_en.required' => 'Enter the English consent text guests tick before uploading.',
            'consent_text_de.required' => 'Enter the German consent text guests tick before uploading.',
        ];
    }

    /**
     * The settings as they are stored, with unticked boxes saved as off.
     *
     * @return array<string, mixed>
     */
    public function settings(): array
    {
        return [
            'sports' => array_values(array_intersect(array_keys(config('cartoon.sports')), $this->input('sports', []))),
            'styles' => array_values(array_intersect(array_keys(config('cartoon.styles')), $this->input('styles', []))),
            'frame_enabled' => $this->boolean('frame_enabled'),
            'frame_color_source' => $this->input('frame_color_source'),
            'frame_color' => strtolower($this->input('frame_color')),
            'co_sponsor_enabled' => $this->boolean('co_sponsor_enabled'),
            'bubbles_enabled' => $this->boolean('bubbles_enabled'),
            'per_guest_limit' => $this->integer('per_guest_limit'),
            'event_limit' => $this->integer('event_limit'),
            'hourly_limit' => $this->integer('hourly_limit'),
            'send_to_foto_queue' => $this->boolean('send_to_foto_queue'),
            'consent_text_en' => trim($this->input('consent_text_en')),
            'consent_text_de' => trim($this->input('consent_text_de')),
        ];
    }
}
