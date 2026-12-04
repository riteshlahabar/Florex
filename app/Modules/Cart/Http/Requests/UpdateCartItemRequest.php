<?php

declare(strict_types=1);

namespace Florex\Cart\Http\Requests;

/**
 * Changing a line's quantity.
 *
 * Zero is not accepted - removing a line is DELETE, so that "set to 0" and
 * "delete" cannot drift into two different behaviours.
 */
class UpdateCartItemRequest extends CartRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'quantity.required' => 'Please enter a quantity.',
            'quantity.min' => 'Please choose at least 1, or remove the item.',
            'quantity.max' => 'Please choose 99 or fewer. For a larger order, do contact us.',
        ];
    }

    public function quantity(): int
    {
        return (int) $this->validated('quantity');
    }
}
