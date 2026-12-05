<?php

declare(strict_types=1);

namespace Florex\Catalog\Repositories\Admin;

use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductImage;

/**
 * A product's gallery. The first image by sort order is the one the shop
 * grid shows, so order is the thing staff actually edit.
 */
class ProductImageRepository
{
    public function add(Product $product, string $path, ?string $alt, ?int $sortOrder): ProductImage
    {
        return $product->images()->create([
            'path' => $path,
            'alt' => $alt,
            // Appended by default: a new photo should not silently become
            // the product's cover.
            'sort_order' => $sortOrder ?? ((int) $product->images()->max('sort_order') + 1),
        ]);
    }

    /**
     * @param  array{alt?: string|null, sort_order?: int}  $attributes
     */
    public function update(ProductImage $image, array $attributes): void
    {
        $image->update($attributes);
    }

    public function remove(ProductImage $image): void
    {
        $image->delete();
    }
}
