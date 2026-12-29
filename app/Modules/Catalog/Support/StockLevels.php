<?php

declare(strict_types=1);

namespace Florex\Catalog\Support;

use Florex\Catalog\Actions\FlagLowStockAction;
use Florex\Catalog\Enums\StockLevel;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Florex\Content\Repositories\SettingsRepository;
use Illuminate\Database\Eloquent\Builder;

/**
 * Says whether a variant or product is in stock, low or out, by what is free to
 * sell: stock less what orders are holding.
 *
 * One per request, so a page of cards reads the low-stock setting once.
 */
class StockLevels
{
    private ?int $threshold = null;

    public function __construct(private readonly SettingsRepository $settings) {}

    public function of(ProductVariant $variant): StockLevel
    {
        return $this->forAvailable($variant->availableStock());
    }

    /**
     * A product is as well stocked as its best variant on sale, so it is low only
     * when no variant has plenty. Reads the loaded variants.
     */
    public function ofProduct(Product $product): StockLevel
    {
        $variants = $product->relationLoaded('variants') ? $product->variants->where('is_active', true) : collect();

        return $this->forAvailable((int) $variants->max(fn (ProductVariant $variant): int => $variant->availableStock()));
    }

    public function threshold(): int
    {
        return $this->threshold ??= max(0, $this->settings->integer(
            FlagLowStockAction::THRESHOLD_SETTING,
            FlagLowStockAction::DEFAULT_THRESHOLD,
        ));
    }

    /**
     * Only the variants at one level: forAvailable() in SQL. Added up, never taken
     * away: both columns are unsigned, and MySQL refuses a result below zero.
     *
     * @param  Builder<ProductVariant>  $variants
     * @return Builder<ProductVariant>
     */
    public function narrow(Builder $variants, StockLevel $level): Builder
    {
        return match ($level) {
            StockLevel::OutOfStock => $variants->whereColumn('product_variants.stock', '<=', 'product_variants.reserved_stock'),
            StockLevel::LowStock => $variants->whereColumn('product_variants.stock', '>', 'product_variants.reserved_stock')
                ->whereRaw('product_variants.stock <= product_variants.reserved_stock + ?', [$this->threshold()]),
            StockLevel::InStock => $variants
                ->whereRaw('product_variants.stock > product_variants.reserved_stock + ?', [$this->threshold()]),
        };
    }

    public function forAvailable(int $available): StockLevel
    {
        return match (true) {
            $available <= 0 => StockLevel::OutOfStock,
            $available <= $this->threshold() => StockLevel::LowStock,
            default => StockLevel::InStock,
        };
    }
}
