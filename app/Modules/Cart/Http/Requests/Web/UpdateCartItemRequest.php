<?php

declare(strict_types=1);

namespace Florex\Cart\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Changing a line quantity. The item itself is resolved against the
 * visitor's own cart by the controller, so no id is validated here.
 */
class UpdateCartItemRequest extends FormRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'quantity.required' => 'Enter a quantity.',
            'quantity.min' => 'Choose at least one, or remove the item.',
            'quantity.max' => 'For larger quantities please contact FLOREX directly.',
        ];
    }

    public function quantity(): int
    {
        return (int) $this->validated()['quantity'];
    }
}
