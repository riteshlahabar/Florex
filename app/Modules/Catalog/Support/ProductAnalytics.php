<?php

declare(strict_types=1);

namespace Florex\Catalog\Support;

use App\Support\Analytics\AnalyticsEvent;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Florex\Customers\Support\PriceAccess;

/**
 * A product as Google Analytics is told about it. The price is included only for
 * a customer who may see prices, so it is never in a guest's page source.
 */
class ProductAnalytics
{
    public function __construct(private readonly PriceAccess $access) {}

    public function viewItem(Product $product, ?ProductVariant $variant): AnalyticsEvent
    {
        $item = [
            'item_id' => $variant->sku ?? $product->sku,
            'item_name' => $product->name,
            'item_category' => $product->category?->name,
            'item_variant' => $variant?->name,
        ];

        if ($variant === null || ! $this->access->visible()) {
            return new AnalyticsEvent('view_item', ['items' => [array_filter($item)]]);
        }

        $price = AnalyticsEvent::amount($variant->price_paise);

        return new AnalyticsEvent('view_item', [
            'currency' => 'INR',
            'value' => $price,
            'items' => [[...array_filter($item), 'price' => $price]],
        ]);
    }
}
