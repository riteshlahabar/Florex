<?php

declare(strict_types=1);

namespace Florex\Catalog\Support;

use App\Support\Seo\JsonLd;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductImage;

/**
 * A product's structured data. It has no offer, price or discount for anyone:
 * the page is public and prices are for approved customers only.
 */
final class ProductSchema
{
    /**
     * @return array<string, mixed>
     */
    public static function for(Product $product): array
    {
        return JsonLd::thing('Product', [
            'name' => $product->name,
            'url' => route('product', $product->slug),
            'description' => self::description($product) ?? $product->description,
            'image' => $product->images->map(fn (ProductImage $image): string => asset($image->path))->values()->all(),
            'sku' => $product->sku,
            'category' => $product->category?->name,
            'color' => $product->relationLoaded('colours') ? $product->colours->pluck('name')->implode(', ') : null,
            'brand' => filled(setting('brand.name')) ? ['@type' => 'Brand', 'name' => setting('brand.name')] : null,
            'aggregateRating' => $product->rating_count > 0 ? [
                '@type' => 'AggregateRating',
                'ratingValue' => (string) $product->rating_avg,
                'reviewCount' => (int) $product->rating_count,
            ] : null,
        ]);
    }

    /**
     * The description for search results: the one typed for them, else the short one.
     */
    public static function description(Product $product): ?string
    {
        return filled($product->meta_description) ? $product->meta_description : ($product->short_description ?: null);
    }

    private function __construct() {}
}
