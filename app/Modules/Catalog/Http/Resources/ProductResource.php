<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Resources;

use Florex\Catalog\Http\Resources\Concerns\PresentsProductPricing;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductImage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The full product, for the product page.
 *
 * `price_from` quotes the variant a card would quote, so the price a customer
 * saw in the grid is the price they see on arrival.
 *
 * @mixin Product
 */
final class ProductResource extends JsonResource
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
            'description' => $this->description,
            'care_instructions' => $this->care_instructions,
            // Cast to array on the model; an empty list rather than null so the
            // client needs no null check before iterating.
            'contains' => $this->contains ?? [],
            'category' => $this->whenLoaded(
                'category',
                fn () => $this->category === null ? null : (new CategoryResource($this->category))->resolve($request),
            ),
            'images' => $this->whenLoaded('images', fn () => $this->images
                ->map(fn (ProductImage $image): array => [
                    'url' => $this->imageUrl($image->path),
                    'alt' => $image->alt ?? $this->name,
                ])
                ->values()
                ->all()),
            'variants' => $this->whenLoaded(
                'variants',
                fn () => ProductVariantResource::collection($this->variants)->resolve($request),
            ),
            'colours' => $this->whenLoaded(
                'colours',
                fn () => ColourResource::collection($this->colours)->resolve($request),
            ),
            'price_from' => $display?->price->toArray(),
            'mrp' => $display?->mrp?->toArray(),
            // Floored, from GetDisplayPriceAction - never computed here.
            'discount_percent' => $display?->discountPercent ?? 0,
            'rating' => [
                'average' => (float) $this->rating_avg,
                'count' => (int) $this->rating_count,
            ],
            'is_available' => $display !== null,
            'meta' => [
                'title' => $this->meta_title ?? $this->name,
                'description' => $this->meta_description,
            ],
        ];
    }
}
