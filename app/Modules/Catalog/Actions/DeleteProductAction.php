<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use App\Support\Images\ImageStore;
use Florex\Catalog\Data\StockChange;
use Florex\Catalog\Data\VariantFigures;
use Florex\Catalog\Enums\StockMovementType;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Florex\Catalog\Repositories\Admin\ProductAdminRepository;
use Florex\Catalog\Repositories\Admin\ProductVariantImageRepository;
use Florex\Catalog\Repositories\ProductVariantRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Permanently deletes a product with its variants and photos - only when it has
 * never been ordered.
 *
 * Order lines keep their own copy of name, variant and price, but they still
 * point at the variant, and a sale is a financial record: any order history
 * blocks the delete and the admin is offered deactivation instead. Reviews,
 * offers and homepage sections that name the product block it too, with the
 * reason shown. Image files go only when nothing else uses them. The prices and
 * stock that went with it are kept in the change log.
 */
class DeleteProductAction
{
    public function __construct(
        private readonly ProductAdminRepository $products,
        private readonly ImageStore $images,
        private readonly ProductVariantImageRepository $variantPhotos,
        private readonly ProductVariantRepository $variants,
        private readonly RecordVariantFiguresAction $recordFigures,
        private readonly MoveStockAction $moveStock,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(Product $product): void
    {
        $blockers = $this->products->deletionBlockers($product);

        if ($blockers !== []) {
            throw ValidationException::withMessages([
                'product' => "{$product->name} cannot be deleted: it has ".implode(', ', $blockers)
                    .'. Make it inactive instead - it disappears from the shop and its history stays intact.',
            ]);
        }

        $files = [
            ...$product->allImages()->pluck('path')->all(),
            ...$this->variantPhotos->pathsForProduct($product->id),
        ];

        DB::transaction(function () use ($product): void {
            $variants = $this->variants->lockForProduct($product->id);

            $this->recordFigures->handle($product, $variants
                ->map(fn (ProductVariant $variant): array => [$variant, VariantFigures::of($variant), VariantFigures::none()])
                ->all());
            // The stock went with the product: its history ends at nothing.
            $this->moveStock->handle($variants
                ->map(fn (ProductVariant $variant): StockChange => new StockChange($variant, StockMovementType::Adjusted, 0, 0, 'Product deleted'))
                ->all());

            $product->allImages()->delete();
            $product->variants()->delete();
            $product->colours()->detach();
            $product->delete();
        });

        foreach (array_unique($files) as $path) {
            $this->images->deleteIfUnused($path);
        }
    }
}
