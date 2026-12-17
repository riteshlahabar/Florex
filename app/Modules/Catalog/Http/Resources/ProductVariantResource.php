<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Resources;

use Florex\Catalog\Data\DisplayPrice;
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
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'sku' => $this->sku,
            'price' => $this->price_paise?->toArray(),
            'mrp' => $this->mrp_paise?->toArray(),
            // Through the DTO, so a variant row and the product headline derive
            // the percentage the same way - floored, never rounded up.
            'discount_percent' => DisplayPrice::forVariant($this->resource)->discountPercent,
            'is_default' => (bool) $this->is_default,
            // Added: stock still free to sell (stock minus other orders' holds).
            'available_stock' => max(0, (int) $this->stock - (int) $this->reserved_stock),
            'is_in_stock' => (int) $this->stock - (int) $this->reserved_stock > 0,
            'image' => $this->image === null ? null : asset($this->image),
        ];
    }
}
