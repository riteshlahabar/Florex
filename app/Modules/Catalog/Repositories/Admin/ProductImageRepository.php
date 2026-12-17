<?php

declare(strict_types=1);

namespace Florex\Catalog\Repositories\Admin;

use Florex\Catalog\Enums\ProductImageKind;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductImage;

/**
 * A product's gallery. The first image by sort order is the one the shop
 * grid shows, so order is the thing staff actually edit.
 */
class ProductImageRepository
{
    public function add(Product $product, string $path, ProductImageKind $kind, ?string $alt, ?int $sortOrder): ProductImage
    {
        return $product->allImages()->create([
            'path' => $path,
            'kind' => $kind,
            'alt' => $alt,
            // Appended by default within its own gallery.
            'sort_order' => $sortOrder ?? ((int) $product->allImages()->where('kind', $kind->value)->max('sort_order') + 1),
        ]);
    }

    public function main(Product $product, ProductImageKind $kind): ?ProductImage
    {
        return $product->allImages()->where('kind', $kind->value)->first();
    }

    /**
     * @param  array{alt?: string|null, sort_order?: int, path?: string}  $attributes
     */
    public function update(ProductImage $image, array $attributes): void
    {
        $image->update($attributes);
    }

    public function remove(ProductImage $image): void
    {
        $image->delete();
    }

    /**
     * @return array<int, string>
     */
    public function pathsFor(Product $product): array
    {
        return $product->allImages()->pluck('path')->all();
    }
}
