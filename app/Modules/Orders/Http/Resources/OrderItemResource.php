<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Resources;

use Florex\Catalog\Enums\VariantUnit;
use Florex\Orders\Models\OrderItem;
use Florex\Orders\Support\ReviewedProducts;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One line of a placed order.
 *
 * Every field is the snapshot taken at placement, not a live read through the
 * variant: renaming a product or re-pricing it must not rewrite what the
 * customer was charged. `product_slug` and `is_reviewed` are the exceptions:
 * they point at the live product so the app can offer a review.
 *
 * @mixin OrderItem
 */
final class OrderItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'product_name' => $this->product_name,
            'variant_name' => $this->variant_name,
            'sku' => $this->sku,
            'quantity' => $this->quantity,
            // The unit as it was when the order was placed (order_items.unit).
            ...VariantUnit::of($this->unit)->toApi(),
            'unit_price' => $this->unit_price_paise->toArray(),
            'line_total' => $this->line_total_paise->toArray(),
            // Live reads, for the review link: null when the product is gone.
            // Callers eager-load items.variant.product (no query per line).
            'product_slug' => $this->variant?->product?->slug,
            'is_reviewed' => $this->isReviewed($request),
        ];
    }

    private function isReviewed(Request $request): bool
    {
        $userId = $request->user()?->getAuthIdentifier();

        return $userId !== null
            && app(ReviewedProducts::class)->has((int) $userId, $this->variant?->product_id);
    }
}
