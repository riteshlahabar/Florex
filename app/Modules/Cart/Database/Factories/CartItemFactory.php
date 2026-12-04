<?php

declare(strict_types=1);

namespace Florex\Cart\Database\Factories;

use Florex\Cart\Models\Cart;
use Florex\Cart\Models\CartItem;
use Florex\Catalog\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * unit_price_paise is the snapshot taken when the item was added; Orders
 * re-prices from the variant at placement.
 *
 * @extends Factory<CartItem>
 */
class CartItemFactory extends Factory
{
    protected $model = CartItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'cart_id' => Cart::factory(),
            'product_variant_id' => ProductVariant::factory(),
            'quantity' => 1,
            'unit_price_paise' => 79500,
        ];
    }
}
