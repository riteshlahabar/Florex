<?php

declare(strict_types=1);

namespace Florex\Cart\Http\Resources;

use Florex\Cart\Models\CartItem;
use Florex\Catalog\Enums\VariantUnit;
use Florex\Catalog\Support\QuantityRule;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One cart line.
 *
 * Two prices are reported on purpose. `unit_price` is what the customer saw
 * when they added it; `current_unit_price` is what the variant costs now.
 * Orders re-prices at placement, so when these differ the client must show the
 * new figure rather than let a customer reach the pay button expecting the old
 * one - that is the same mismatch PRICE_CHANGED answers at placement.
 *
 * @mixin CartItem
 */
final class CartItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $variant = $this->variant;
        $product = $variant?->product;
        $current = $variant?->price_paise;

        return [
            'id' => $this->id,
            'quantity' => $this->quantity,
            'variant' => $variant === null ? null : [
                'id' => $variant->id,
                'name' => $variant->name,
                'sku' => $variant->sku,
                'is_active' => (bool) $variant->is_active,
                // unit, unit_label, unit_label_plural: "2 bundles", "₹500 / bundle".
                ...VariantUnit::of($variant->unit)->toApi(),
                // Added 28-12-2026: min_quantity, quantity_step, max_quantity.
                ...QuantityRule::of($variant)->toApi(),
                'stems_per_pack' => $variant->stems_per_pack,
            ],
            'product' => $product === null ? null : [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'image' => $this->productImage(),
            ],
            'unit_price' => $this->unit_price_paise->toArray(),
            'current_unit_price' => $current?->toArray(),
            'price_changed' => $current !== null && ! $current->equals($this->unit_price_paise),
            // Computed from the live price where there is one, so the line adds
            // up to what placement would charge.
            'line_total' => ($current ?? $this->unit_price_paise)->times($this->quantity)->toArray(),
            // A variant withdrawn after it was added cannot be ordered; the
            // client must prompt for its removal rather than fail at checkout.
            'is_available' => $this->resource->isAvailable(),
            // Added 28-12-2026: false when the quantity no longer fits the
            // minimum and step; the line needs a new quantity before checkout.
            'is_quantity_allowed' => QuantityRule::of($variant)->allows((int) $this->quantity),
            // Same definition as the product API's per-variant `is_in_stock`:
            // stock not held by other orders. The count itself is never sent.
            'is_in_stock' => (bool) $variant?->isInStock(),
        ];
    }

    private function productImage(): ?string
    {
        $path = $this->variant?->product?->images?->first()?->path;

        return $path === null ? null : asset($path);
    }
}
