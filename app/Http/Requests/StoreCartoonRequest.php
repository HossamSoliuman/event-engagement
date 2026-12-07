<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A guest's selfie for the cartoon module, validated like a Foto Bomb photo.
 * `pass` is the signed upload pass from the guest page and `contact_url` the
 * hidden honeypot field; the controller checks both.
 */
class StoreCartoonRequest extends FormRequest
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
            'photo' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:10240'],
            'consent' => ['accepted'],
            'pass' => ['nullable', 'string', 'max:2000'],
            'contact_url' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'photo.required' => 'Please choose a photo.',
            'photo.image' => 'Please choose a photo.',
            'photo.mimes' => 'Please upload a JPG, PNG or WEBP photo.',
            'photo.max' => 'The photo can be 10 MB at most.',
            'consent.accepted' => 'Please tick the box to agree before sending your photo.',
        ];
    }
}
