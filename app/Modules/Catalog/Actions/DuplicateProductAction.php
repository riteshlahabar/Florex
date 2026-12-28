<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use App\Support\Admin\UniqueName;
use Closure;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Florex\Catalog\Repositories\Admin\ProductAdminRepository;
use Florex\Catalog\Repositories\Admin\ProductImageRepository;
use Florex\Catalog\Repositories\Admin\ProductVariantImageRepository;
use Florex\Catalog\Repositories\ProductVariantRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * A copy of a product to start a similar one from: its details, colours,
 * variants, prices and photos.
 *
 * Not copied: stock (0), the featured mark, the search engine texts, reviews
 * and the archive mark. The copy is off sale until staff have checked it. Name, page address and every
 * SKU get their own free value. Photo rows point at the same files; ImageStore
 * keeps a file while any record still uses it.
 */
class DuplicateProductAction
{
    private const int NAME_LENGTH = 180;

    private const int SKU_LENGTH = 40;

    public function __construct(
        private readonly ProductAdminRepository $products,
        private readonly ProductVariantRepository $variants,
        private readonly ProductImageRepository $images,
        private readonly ProductVariantImageRepository $variantImages,
        private readonly SaveProductAction $saveProduct,
        private readonly SaveProductVariantAction $saveVariant,
    ) {}

    public function handle(Product $product): Product
    {
        $product->loadMissing(['variants.images', 'colours', 'allImages']);

        return DB::transaction(function () use ($product): Product {
            $names = new UniqueName(Product::class);
            $name = $this->freeName($product->name, $names);

            $copy = $this->saveProduct->handle(null, [
                ...$product->only($this->copiedColumns($product)),
                'name' => $name,
                'slug' => $names->freeSlug($name),
                'sku' => $this->freeSku($product->sku, $this->products->skuTaken(...)),
                'is_active' => false,
                'is_featured' => false,
            ], $product->colours->modelKeys());

            foreach ($product->variants as $variant) {
                $this->copyVariant($copy, $variant);
            }

            foreach ($product->allImages as $image) {
                $this->images->add($copy, $image->path, $image->kind, $image->alt, $image->sort_order);
            }

            return $copy;
        });
    }

    /**
     * @return array<int, string>
     */
    private function copiedColumns(Product $product): array
    {
        return array_values(array_diff(
            $product->getFillable(),
            ['name', 'slug', 'sku', 'is_active', 'is_featured', 'meta_title', 'meta_description'],
        ));
    }

    private function copyVariant(Product $copy, ProductVariant $variant): void
    {
        $columns = array_diff($variant->getFillable(), ['product_id', 'sku', 'stock', 'price_paise', 'mrp_paise']);

        $new = $this->saveVariant->handle($copy, null, [
            ...$variant->only($columns),
            'sku' => $this->freeSku($variant->sku, fn (string $sku): bool => $this->variants->skuTaken($sku, 0)),
            'price_paise' => $variant->price_paise->paise,
            'mrp_paise' => $variant->mrp_paise?->paise,
            'stock' => 0,
        ]);

        foreach ($variant->images as $photo) {
            $this->variantImages->add($new, $photo->path, (int) $photo->sort_order);
        }
    }

    private function freeName(string $name, UniqueName $names): string
    {
        for ($n = 1; ; $n++) {
            $suffix = $n === 1 ? ' (copy)' : " (copy {$n})";
            $candidate = mb_substr($name, 0, self::NAME_LENGTH - mb_strlen($suffix)).$suffix;

            if (! $names->isTaken($candidate)) {
                return $candidate;
            }
        }
    }

    /**
     * @param  Closure(string): bool  $taken
     */
    private function freeSku(string $sku, Closure $taken): string
    {
        for ($n = 1; ; $n++) {
            $suffix = '-COPY'.($n === 1 ? '' : $n);
            $candidate = rtrim(Str::substr($sku, 0, self::SKU_LENGTH - strlen($suffix)), '-').$suffix;

            if (! $taken($candidate)) {
                return $candidate;
            }
        }
    }
}
