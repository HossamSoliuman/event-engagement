<?php

namespace App\Http\Requests;

use App\Models\CartoonSponsor;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class StoreCartoonSponsorRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:100'],
            'logo' => ['bail', $this->logoRequirement(), 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120', $this->visibleLogo(...)],
            'brand_color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'role' => ['required', Rule::in(array_keys(CartoonSponsor::ROLES))],
            'placements' => ['required', 'array', 'min:1'],
            'placements.*' => ['string', Rule::in([...array_keys(config('cartoon.placements')), CartoonSponsor::FRAME_ONLY])],
            'share' => ['required', 'integer', 'min:1', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Enter the sponsor name.',
            'logo.required' => 'Upload the sponsor logo.',
            'logo.image' => 'The logo must be an image.',
            'logo.mimes' => 'Upload the logo as PNG, JPG or WEBP. A transparent PNG works best.',
            'logo.max' => 'The logo can be 5 MB at most.',
            'brand_color.regex' => 'The brand colour must be a hex colour like #1B4A8C.',
            'role.in' => 'Choose main sponsor, co-sponsor or both.',
            'placements.required' => 'Choose where the logo goes, or Frame only.',
            'placements.min' => 'Choose where the logo goes, or Frame only.',
            'placements.*.in' => 'One of the logo placements is unknown.',
            'share.min' => 'The share must be at least 1.',
            'share.max' => 'The share can be 100 at most.',
        ];
    }

    /**
     * The sponsor's attributes, without the logo file. Frame only wins over
     * any placement ticked next to it.
     *
     * @return array<string, mixed>
     */
    public function sponsorAttributes(): array
    {
        $placements = (array) $this->input('placements', []);

        return [
            'name' => trim($this->input('name')),
            'brand_color' => $this->filled('brand_color') ? strtolower($this->input('brand_color')) : null,
            'role' => $this->input('role'),
            'placements' => in_array(CartoonSponsor::FRAME_ONLY, $placements, true)
                ? [CartoonSponsor::FRAME_ONLY]
                : array_values(array_intersect(array_keys(config('cartoon.placements')), $placements)),
            'share' => $this->integer('share'),
            'is_active' => $this->boolean('is_active'),
        ];
    }

    /**
     * Refuses a logo that would not show on its card, like white on white. A
     * file that can't be read is left to the controller, which reports it.
     */
    protected function visibleLogo(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile) {
            return;
        }

        try {
            $blank = CartoonSponsor::isBlankLogo($value->getRealPath());
        } catch (\Throwable) {
            return;
        }

        if ($blank) {
            $fail('This logo is all one colour, so it would not be visible. Upload a transparent PNG, or a version with a coloured background.');
        }
    }

    protected function logoRequirement(): string
    {
        return 'required';
    }
}
