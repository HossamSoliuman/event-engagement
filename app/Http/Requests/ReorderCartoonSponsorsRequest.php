<?php

namespace App\Http\Requests;

use App\Models\Event;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ReorderCartoonSponsorsRequest extends FormRequest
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
            'order' => ['required', 'array'],
            'order.*' => ['integer', 'distinct'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'order.required' => 'Send the sponsors in their new order.',
            'order.*.integer' => 'The sponsor order is invalid.',
            'order.*.distinct' => 'The sponsor order is invalid.',
        ];
    }

    /**
     * The order must list exactly this event's sponsors, so a page left open
     * while someone else added or removed one can't scramble the order.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            /** @var Event $event */
            $event = $this->route('event');
            $current = $event->cartoonSponsors()->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all();

            if ($this->orderedIds() === [] || collect($this->orderedIds())->sort()->values()->all() !== $current) {
                $validator->errors()->add('order', 'The sponsor list changed in the meantime. Reload the page and try again.');
            }
        });
    }

    /**
     * @return list<int>
     */
    public function orderedIds(): array
    {
        return array_map('intval', array_values((array) $this->input('order', [])));
    }
}
