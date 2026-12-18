<?php

declare(strict_types=1);

namespace Florex\Catalog\Repositories\Admin;

use Florex\Catalog\Models\ProductVariant;
use Florex\Catalog\Models\ProductVariantImage;
use Illuminate\Database\Eloquent\Collection;

/**
 * A variant's photos. Every query is scoped to the variant, so an id posted
 * for another variant's photo is simply never found.
 */
class ProductVariantImageRepository
{
    /**
     * @return Collection<int, ProductVariantImage>
     */
    public function forVariant(ProductVariant $variant): Collection
    {
        return ProductVariantImage::query()
            ->where('product_variant_id', $variant->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    public function countForVariant(int $variantId): int
    {
        return ProductVariantImage::query()->where('product_variant_id', $variantId)->count();
    }

    public function add(ProductVariant $variant, string $path, int $sortOrder): ProductVariantImage
    {
        return ProductVariantImage::query()->create([
            'product_variant_id' => $variant->id,
            'path' => $path,
            'sort_order' => $sortOrder,
        ]);
    }

    public function setOrder(ProductVariantImage $image, int $sortOrder): void
    {
        if ($image->sort_order !== $sortOrder) {
            $image->update(['sort_order' => $sortOrder]);
        }
    }

    /**
     * @param  array<int, int>  $ids
     */
    public function delete(ProductVariant $variant, array $ids): void
    {
        if ($ids !== []) {
            ProductVariantImage::query()->where('product_variant_id', $variant->id)->whereKey($ids)->delete();
        }
    }

    /**
     * Every photo path of a product's variants, for deleting the product.
     *
     * @return array<int, string>
     */
    public function pathsForProduct(int $productId): array
    {
        return ProductVariantImage::query()
            ->whereHas('variant', fn ($variants) => $variants->where('product_id', $productId))
            ->pluck('path')
            ->all();
    }
}
