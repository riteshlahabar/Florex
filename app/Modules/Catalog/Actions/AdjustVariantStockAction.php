<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Data\StockChange;
use Florex\Catalog\Data\VariantFigures;
use Florex\Catalog\Enums\StockAdjustment;
use Florex\Catalog\Models\ProductVariant;
use Florex\Catalog\Repositories\ProductVariantRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Staff add stock to a variant or take some out, saying why. Stock never goes
 * below what orders are already holding, so nobody can write off flowers a
 * customer was promised.
 *
 * It works on the count as it is now, under the row's lock, not on the one the
 * page was opened with.
 */
class AdjustVariantStockAction
{
    public const int MAX_STOCK = 1000000;

    public function __construct(
        private readonly ProductVariantRepository $variants,
        private readonly MoveStockAction $moveStock,
        private readonly RecordVariantFiguresAction $recordFigures,
        private readonly FlagLowStockAction $flagLowStock,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(int $variantId, StockAdjustment $adjustment, int $quantity, string $reason, ?string $remarks): ProductVariant
    {
        return DB::transaction(function () use ($variantId, $adjustment, $quantity, $reason, $remarks): ProductVariant {
            /** @var ProductVariant $variant */
            $variant = $this->variants->lockForUpdate([$variantId], ['product'])->firstOrFail();

            $before = (int) $variant->stock;
            $reserved = (int) $variant->reserved_stock;
            $after = $before + $adjustment->signed($quantity);
            $this->assertPossible($before, $reserved, $after);

            $figures = VariantFigures::of($variant);
            $this->moveStock->handle([
                new StockChange($variant, $adjustment->type(), $after, $reserved, $reason, $remarks),
            ]);
            $this->recordFigures->handle($variant->product, [[$variant, $figures, VariantFigures::of($variant)]]);
            $this->flagLowStock->handle($variant, $before, $after);

            return $variant;
        });
    }

    private function assertPossible(int $before, int $reserved, int $after): void
    {
        $message = match (true) {
            $after > self::MAX_STOCK => 'Stock can be up to '.self::MAX_STOCK.'. There are '.$before.' now.',
            $after < $reserved => 'You can take out up to '.max(0, $before - $reserved).': '.$before.' in stock, '.$reserved.' reserved for orders.',
            default => null,
        };

        if ($message !== null) {
            throw ValidationException::withMessages(['quantity' => $message]);
        }
    }
}
