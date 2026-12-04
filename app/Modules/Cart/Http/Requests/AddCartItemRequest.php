<?php

declare(strict_types=1);

namespace Florex\Cart\Http\Requests;

/**
 * Adding a line.
 *
 * The price is NOT accepted from the client - `AddToCartAction` snapshots it
 * from the variant. A client-supplied price would let anyone choose what they
 * pay, and placement re-prices anyway.
 */
class AddCartItemRequest extends CartRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            // A florist order, not a warehouse one: 99 of anything is a
            // mistake or an attack on the slot capacity, not a purchase.
            'quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'variant_id.required' => 'Please choose a size or variant.',
            'variant_id.exists' => 'That option is no longer available.',
            'quantity.min' => 'Please choose at least 1.',
            'quantity.max' => 'Please choose 99 or fewer. For a larger order, do contact us.',
        ];
    }

    public function variantId(): int
    {
        return (int) $this->validated('variant_id');
    }

    public function quantity(): int
    {
        $quantity = $this->validated('quantity');

        return is_numeric($quantity) ? (int) $quantity : 1;
    }
}
