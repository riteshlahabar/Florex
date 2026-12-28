<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Resources;

use Florex\Catalog\Enums\VariantUnit;
use Florex\Catalog\Http\Resources\Concerns\PresentsProductPricing;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductImage;
use Florex\Catalog\Models\ProductVariant;
use Florex\Catalog\Support\QuantityRule;
use Florex\Catalog\Support\StockLevels;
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
        // Null for anyone but an approved customer.
        $quoted = $this->pricesVisible() ? $display : null;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'sku' => $this->sku,
            'image' => $this->imageUrl($this->primaryImagePath()),
            // Added: the phone image when one exists, otherwise the same as `image`.
            'mobile_image' => $this->imageUrl($this->mobileImagePath() ?? $this->primaryImagePath()),
            'short_description' => $this->short_description,
            'category' => $this->whenLoaded('category', fn () => [
                'name' => $this->category?->name,
                'slug' => $this->category?->slug,
            ]),
            'price' => $quoted?->price->toArray(),
            'mrp' => $quoted?->mrp?->toArray(),
            // Floored, from GetDisplayPriceAction - a 19.8% saving must never
            // be advertised as 20%, and this Resource must never compute it.
            'discount_percent' => $quoted?->discountPercent ?? 0,
            // The unit of the variant the price is for: "₹500 / bundle".
            ...VariantUnit::of($display?->variant->unit)->toApi(),
            'rating' => [
                'average' => (float) $this->rating_avg,
                'count' => (int) $this->rating_count,
            ],
            'is_featured' => (bool) $this->is_featured,
            // Added 28-12-2026: any of seasonal, popular, best_selling.
            'labels' => array_column($this->resource->labels(), 'value'),
            // Added 28-12-2026: the quoted variant's quantity rule, so a card's
            // add button can start at min_quantity.
            ...QuantityRule::of($display?->variant)->toApi(),
            // No active variant means nothing to add to a cart, whatever else
            // the row says - and no price, rather than a price of zero.
            'is_available' => $display !== null,
            // Added: false when every active variant is sold out - show "Out of
            // Stock" and disable buying, but keep the product listed.
            'is_in_stock' => $this->resource->relationLoaded('variants')
                && $this->variants->where('is_active', true)->contains(
                    fn (ProductVariant $variant): bool => $variant->isInStock(),
                ),
            // Added 25-12-2026: in_stock, low_stock or out_of_stock - never how many.
            'stock_status' => app(StockLevels::class)->ofProduct($this->resource)->value,
        ];
    }

    private function mobileImagePath(): ?string
    {
        if (! $this->resource->relationLoaded('mobileImages')) {
            return null;
        }

        /** @var ProductImage|null $image */
        $image = $this->mobileImages->first();

        return $image?->path;
    }

    /**
     * `images` puts the main desktop image first, then the gallery in order.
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
