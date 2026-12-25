<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Data\VariantInput;
use Florex\Catalog\Enums\ProductImageKind;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Repositories\ProductVariantRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Saves the whole product form: the product, its variants and its new photos.
 *
 * All or nothing. The three Actions each do their own part; the transaction
 * around them undoes the rows if any part fails, and ImageStore ties the files
 * to it: new ones are deleted on a rollback, replaced ones only after a commit.
 *
 * A saved variant missing from `$variants` is left alone. Variants are never
 * deleted here - past orders point at them.
 */
class SaveProductWithVariantsAction
{
    public function __construct(
        private readonly SaveProductAction $saveProduct,
        private readonly SaveProductVariantAction $saveVariant,
        private readonly AddProductImageAction $addImage,
        private readonly ProductVariantRepository $variants,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<int, int>|null  $colourIds
     * @param  array<int, VariantInput>  $variants
     * @param  array<int, array{0: ProductImageKind, 1: UploadedFile}>  $photos
     */
    public function handle(?Product $product, array $attributes, ?array $colourIds, array $variants, array $photos): Product
    {
        return DB::transaction(function () use ($product, $attributes, $colourIds, $variants, $photos): Product {
            $product = $this->saveProduct->handle($product, $attributes, $colourIds);

            // All locked first, in the order an order locks them, so none can change
            // a stock count while it is being edited. Each is read again below: saving
            // one may clear the default mark on another.
            $this->variants->lockForProduct($product->id);

            foreach ($variants as $row) {
                $variant = $row->id === null ? null : $product->variants()->lockForUpdate()->findOrFail($row->id);
                $this->saveVariant->handle($product, $variant, $row->attributes, $row->photoIds, $row->photos);
            }

            foreach ($photos as [$kind, $file]) {
                $this->addImage->handle($product, $file, $kind, $product->name, null);
            }

            return $product;
        });
    }
}
