<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Models\Product;
use Florex\Catalog\Repositories\ProductVariantRepository;
use Florex\Delivery\Data\DeliveryLimits;
use Florex\Delivery\Data\ProductDeliveryLimit;
use Florex\Delivery\Enums\DateRule;

/**
 * The products' own booking rules (lead time, delivery dates) in the form
 * Delivery's BookingRules applies. For the variants in a cart or on an order,
 * or for the product on a page.
 */
final class GetDeliveryLimitsAction
{
    public function __construct(private readonly ProductVariantRepository $variants) {}

    /**
     * @param  array<int, int>  $variantIds
     */
    public function forVariants(array $variantIds): DeliveryLimits
    {
        return $variantIds === []
            ? DeliveryLimits::none()
            : $this->forProducts($this->variants->withProducts($variantIds)->pluck('product')->filter()->unique('id'));
    }

    /**
     * @param  iterable<Product>  $products
     */
    public function forProducts(iterable $products): DeliveryLimits
    {
        return new DeliveryLimits(collect($products)->map(fn (Product $product): ProductDeliveryLimit => new ProductDeliveryLimit(
            product: $product->name,
            leadTimeDays: (int) $product->lead_time_days,
            rule: $product->delivery_date_rule ?? DateRule::Any,
            dates: $product->delivery_dates ?? [],
        ))->values()->all());
    }
}
