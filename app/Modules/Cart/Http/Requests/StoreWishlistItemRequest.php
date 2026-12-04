<?php

declare(strict_types=1);

namespace Florex\Cart\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Adding a product to the wishlist. The customer is the authenticated one, not
 * a id from the body.
 */
class StoreWishlistItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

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
            'product_id.required' => 'Please choose a product.',
            'product_id.exists' => 'That product is no longer available.',
        ];
    }

    public function productId(): int
    {
        return (int) $this->validated('product_id');
    }
}
