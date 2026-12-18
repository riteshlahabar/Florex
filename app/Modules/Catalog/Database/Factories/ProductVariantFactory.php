<?php

declare(strict_types=1);

namespace Florex\Catalog\Database\Factories;

use App\Support\Money;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Price lives on the variant, in paise.
 *
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
{
    protected $model = ProductVariant::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'name' => 'Standard',
            'unit' => 'piece',
            'sku' => 'FLO-TSTV-'.str_pad((string) fake()->unique()->numberBetween(1, 9999), 3, '0', STR_PAD_LEFT),
            'price_paise' => 79500,
            'mrp_paise' => 99500,
            'stock' => 100,
            'is_default' => true,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }

    public function pricedAt(Money|int $price): static
    {
        return $this->state([
            'price_paise' => $price instanceof Money ? $price->paise : $price,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    /**
     * Stock is 100 by default so a variant is buyable - stock now gates
     * ordering. A test that cares about stock sets its own.
     */
    public function withStock(int $stock): static
    {
        return $this->state(['stock' => $stock]);
    }
}
