<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use App\Support\Images\ImageStore;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Adds or edits a variant - which is where a FLOREX price actually lives.
 *
 * The rule this Action exists for: **a product has at most one default
 * variant.** `GetDisplayPriceAction` reads `firstWhere('is_default', true)`, so
 * with two defaults the price a customer sees depends on load order - the same
 * product quoting different prices on the grid and on its own page, with
 * nothing erroring. Marking one default clears the others, in the same
 * transaction, so there is no moment where two rows claim it.
 *
 * The reverse is left alone deliberately: un-defaulting the only default is
 * allowed, because the display rule already falls back to the cheapest active
 * variant. Refusing it would mean an admin could not change their mind without
 * first creating a second variant.
 */
class SaveProductVariantAction
{
    public function __construct(
        private readonly FlagLowStockAction $flagLowStock,
        private readonly ImageStore $images,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function handle(
        Product $product,
        ?ProductVariant $variant,
        array $attributes,
        ?UploadedFile $image = null,
        bool $removeImage = false,
    ): ProductVariant {
        $oldImage = $variant?->image;

        if ($image !== null || $removeImage) {
            $attributes['image'] = $this->images->resolve($image, $removeImage, $oldImage, 'variants');
        }

        $saved = DB::transaction(function () use ($product, $variant, $attributes): ProductVariant {
            $variant ??= new ProductVariant(['product_id' => $product->id]);

            // Read before the fill. An admin dropping a count to its last few
            // units is one of the two ways stock goes low, and after `fill()`
            // the old number is gone.
            $stockBefore = (int) ($variant->stock ?? 0);

            $variant->fill($attributes);
            $variant->product_id = $product->id;
            $variant->save();

            if ($variant->is_default) {
                ProductVariant::query()
                    ->where('product_id', $product->id)
                    ->whereKeyNot($variant->id)
                    ->update(['is_default' => false]);
            }

            $variant->refresh();

            $this->flagLowStock->handle($variant, $stockBefore, (int) $variant->stock);

            return $variant;
        });

        if ($oldImage !== null && $saved->image !== $oldImage) {
            $this->images->deleteIfUnused($oldImage);
        }

        return $saved;
    }
}
