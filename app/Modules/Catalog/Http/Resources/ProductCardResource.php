<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Resources;

use Florex\Catalog\Http\Resources\Concerns\PresentsProductPricing;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductImage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One tile in a grid or carousel - the shop, a category, search results,
 * related products and the home sections all use this shape.
 *
 * Deliberately smaller than the detail Resource: a 12-product page should not
 * carry twelve descriptions and every gallery image.
 *
 * @mixin Product
 */
final class ProductCardResource extends JsonResource
{
    use PresentsProductPricing;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $display = $this->displayPrice($this->resource);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'sku' => $this->sku,
            'image' => $this->imageUrl($this->primaryImagePath()),
            'category' => $this->whenLoaded('category', fn () => [
                'name' => $this->category?->name,
                'slug' => $this->category?->slug,
            ]),
            'price' => $display?->price->toArray(),
            'mrp' => $display?->mrp?->toArray(),
            // Floored, from GetDisplayPriceAction - a 19.8% saving must never
            // be advertised as 20%, and this Resource must never compute it.
            'discount_percent' => $display?->discountPercent ?? 0,
            'rating' => [
                'average' => (float) $this->rating_avg,
                'count' => (int) $this->rating_count,
            ],
            'is_featured' => (bool) $this->is_featured,
            // No active variant means nothing to add to a cart, whatever else
            // the row says - and no price, rather than a price of zero.
            'is_available' => $display !== null,
        ];
    }

    /**
     * The gallery is already ordered by sort_order, so the first image is the
     * one an admin put first.
     */
    private function primaryImagePath(): ?string
    {
        if (! $this->resource->relationLoaded('images')) {
            return null;
        }

        /** @var ProductImage|null $image */
        $image = $this->images->first();

        return $image?->path;
    }
}
