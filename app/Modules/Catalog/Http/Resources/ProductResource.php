<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Resources;

use App\Support\Dates;
use Florex\Catalog\Enums\VariantUnit;
use Florex\Catalog\Http\Resources\Concerns\PresentsProductPricing;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductImage;
use Florex\Catalog\Models\ProductVariant;
use Florex\Catalog\Support\StockLevels;
use Florex\Delivery\Enums\DateRule;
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
        // Null for anyone but an approved customer.
        $quoted = $this->pricesVisible() ? $display : null;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'sku' => $this->sku,
            'short_description' => $this->short_description,
            'description' => $this->description,
            'care_instructions' => $this->care_instructions,
            // Cast to array on the model; an empty list rather than null so the
            // client needs no null check before iterating.
            'contains' => $this->contains ?? [],
            // Added 28-12-2026. The three texts are null when not filled in.
            'flower_type' => $this->flower_type,
            'variety' => $this->variety,
            'grade' => $this->grade,
            'labels' => array_column($this->resource->labels(), 'value'),
            // Added 28-12-2026: its own booking rules. GET /delivery/dates
            // ?product=slug applies them; these are for showing.
            'lead_time_days' => (int) $this->lead_time_days,
            'delivery_date_rule' => ($this->delivery_date_rule ?? DateRule::Any)->value,
            'delivery_dates' => array_map(Dates::date(...), $this->delivery_dates ?? []),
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
            // Added for phones: the mobile main image and gallery. Empty means
            // use `images` (desktop), cropped. `images` itself is unchanged and
            // still starts with the main desktop image.
            'mobile_images' => $this->whenLoaded('mobileImages', fn () => $this->mobileImages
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
            'price_from' => $quoted?->price->toArray(),
            'mrp' => $quoted?->mrp?->toArray(),
            // Floored, from GetDisplayPriceAction - never computed here.
            'discount_percent' => $quoted?->discountPercent ?? 0,
            // The unit of the variant price_from is for; each variant carries its own.
            ...VariantUnit::of($display?->variant->unit)->toApi(),
            // Prices above are before tax; the rate is the product's own (default 0).
            'tax_rate_percent' => round(((int) $this->tax_rate_bp) / 100, 2),
            'rating' => [
                'average' => (float) $this->rating_avg,
                'count' => (int) $this->rating_count,
            ],
            'is_available' => $display !== null,
            'is_in_stock' => $this->resource->relationLoaded('variants')
                && $this->variants->where('is_active', true)->contains(
                    fn (ProductVariant $variant): bool => $variant->isInStock(),
                ),
            // Added 25-12-2026: in_stock, low_stock or out_of_stock - never how many.
            'stock_status' => app(StockLevels::class)->ofProduct($this->resource)->value,
            'meta' => [
                'title' => $this->meta_title ?? $this->name,
                'description' => $this->meta_description,
            ],
        ];
    }
}
