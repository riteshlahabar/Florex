<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Resources;

use Florex\Catalog\Data\DisplayPrice;
use Florex\Catalog\Enums\VariantUnit;
use Florex\Catalog\Http\Resources\Concerns\PresentsProductPricing;
use Florex\Catalog\Models\ProductVariant;
use Florex\Catalog\Models\ProductVariantImage;
use Florex\Catalog\Support\QuantityRule;
use Florex\Catalog\Support\StockLevels;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The thing a customer actually buys, and the thing that carries the price.
 *
 * Money is never a bare number: paise to compute with, a display string so the
 * client does no currency maths.
 *
 * @mixin ProductVariant
 */
final class ProductVariantResource extends JsonResource
{
    use PresentsProductPricing;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $visible = $this->pricesVisible();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'sku' => $this->sku,
            // What one unit is - price and stock count one: "₹500 / bundle".
            ...VariantUnit::of($this->unit)->toApi(),
            // Added 28-12-2026: how many may be bought (min_quantity, then in
            // steps of quantity_step), and the stems in one unit or null.
            ...QuantityRule::of($this->resource)->toApi(),
            'stems_per_pack' => $this->stems_per_pack,
            // Null for anyone but an approved customer.
            'price' => $visible ? $this->price_paise?->toArray() : null,
            'mrp' => $visible ? $this->mrp_paise?->toArray() : null,
            // Through the DTO, so a variant row and the product headline derive
            // the percentage the same way - floored, never rounded up.
            'discount_percent' => $visible ? DisplayPrice::forVariant($this->resource)->discountPercent : 0,
            'is_default' => (bool) $this->is_default,
            // Added: stock still free to sell (stock minus other orders' holds).
            'available_stock' => $this->availableStock(),
            'is_in_stock' => $this->isInStock(),
            // Added 25-12-2026: in_stock, low_stock or out_of_stock - never how many.
            'stock_status' => app(StockLevels::class)->of($this->resource)->value,
            // `image` is the first photo, kept for older app versions; `images` all of
            // them (up to five) in order. Eager-load `variants.images`.
            'image' => $this->images->first() === null ? null : asset($this->images->first()->path),
            'images' => $this->images->map(fn (ProductVariantImage $photo): string => asset($photo->path))->values()->all(),
        ];
    }
}
