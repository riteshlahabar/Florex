<?php

declare(strict_types=1);

namespace Florex\Cart\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Adding a variant to the cart.
 *
 * The variant must exist; whether it is actually sellable is decided by
 * AddToCartAction through the variant repository, because that answer depends
 * on the product being active too and must be the same for the web and the
 * API.
 */
class AddToCartRequest extends FormRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'variant_id.required' => 'Please choose an option before adding to the cart.',
            'variant_id.exists' => 'That option is no longer available.',
            'quantity.min' => 'Choose at least one.',
            'quantity.max' => 'For larger quantities please contact FLOREX directly.',
        ];
    }

    public function variantId(): int
    {
        return (int) $this->validated()['variant_id'];
    }

    public function quantity(): int
    {
        return (int) ($this->validated()['quantity'] ?? 1);
    }
}
