<?php

declare(strict_types=1);

namespace Florex\Cart\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Adding a product to the wishlist. A wishlist holds products, not variants -
 * it records interest, not a priced choice.
 */
class WishlistRequest extends FormRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'product_id.required' => 'Choose a flower to save.',
            'product_id.exists' => 'That flower is no longer available.',
        ];
    }

    public function productId(): int
    {
        return (int) $this->validated()['product_id'];
    }
}
