<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Data\StockChange;
use Florex\Catalog\Data\VariantFigures;
use Florex\Catalog\Enums\StockMovementType;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Florex\Catalog\Repositories\ProductVariantRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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
 *
 * A changed price, MRP or stock goes in the change log, and a changed stock in the
 * stock history too. For the old number to be the true one, a caller changing it
 * hands over a variant it has locked.
 */
class SaveProductVariantAction
{
    public function __construct(
        private readonly FlagLowStockAction $flagLowStock,
        private readonly SyncVariantPhotosAction $syncPhotos,
        private readonly ProductVariantRepository $variants,
        private readonly RecordVariantFiguresAction $recordFigures,
        private readonly MoveStockAction $moveStock,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<int, int>|null  $keepPhotoIds  the saved photos to keep, in order; null leaves them alone
     * @param  array<int, UploadedFile>  $newPhotos  added after the kept ones (SyncVariantPhotosAction)
     *
     * @throws ValidationException
     */
    public function handle(
        Product $product,
        ?ProductVariant $variant,
        array $attributes,
        ?array $keepPhotoIds = null,
        array $newPhotos = [],
    ): ProductVariant {
        return DB::transaction(function () use ($product, $variant, $attributes, $keepPhotoIds, $newPhotos): ProductVariant {
            $before = $variant === null ? VariantFigures::none() : VariantFigures::of($variant);
            $isNew = $variant === null;
            $variant ??= new ProductVariant(['product_id' => $product->id]);

            // Read before the fill. An admin dropping a count to its last few
            // units is one of the two ways stock goes low, and after `fill()`
            // the old number is gone.
            $stockBefore = (int) ($variant->stock ?? 0);

            $stock = Arr::pull($attributes, 'stock');
            $variant->fill($attributes);
            $variant->product_id = $product->id;
            $variant->save();
            $this->setStock($variant, $stock === null ? $stockBefore : (int) $stock, $isNew);

            // Read before the refresh, which may bring in what an order took meanwhile.
            $stockAfter = (int) $variant->stock;
            $this->recordFigures->handle($product, [[$variant, $before, VariantFigures::of($variant)]]);

            if ($variant->is_default) {
                $this->variants->clearOtherDefaults($product->id, $variant->id);
            }

            $variant->refresh();

            $this->flagLowStock->handle($variant, $stockBefore, $stockAfter);
            $this->syncPhotos->handle($variant, $keepPhotoIds, $newPhotos);

            return $variant;
        });
    }

    /**
     * The count typed on the product form.
     *
     * @throws ValidationException
     */
    private function setStock(ProductVariant $variant, int $stock, bool $isNew): void
    {
        $reserved = (int) $variant->reserved_stock;

        // ProductRequest says so next to the field; an order may have come in since.
        if ($stock < $reserved && $stock !== (int) $variant->stock) {
            throw ValidationException::withMessages([
                'variants' => "{$variant->name}: stock cannot be below the {$reserved} reserved for orders.",
            ]);
        }

        $this->moveStock->handle([$isNew
            ? new StockChange($variant, StockMovementType::Opening, $stock, $reserved, 'New variant')
            : new StockChange($variant, StockMovementType::Adjusted, $stock, $reserved, 'Changed on the product form'),
        ]);
    }
}
