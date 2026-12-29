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
        return $this->forCounts($variant->availableStock(), (int) $variant->min_quantity);
    }

    /**
     * A product is as well stocked as its best variant on sale, so it is low only
     * when no variant has plenty. Reads the loaded variants.
     */
    public function ofProduct(Product $product): StockLevel
    {
        $variants = $product->relationLoaded('variants')
            ? $product->variants->filter(fn (ProductVariant $variant): bool => $variant->is_active && $variant->isInStock())
            : collect();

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
     * Only the variants at one level: forCounts() in SQL. Added up, never taken
     * away: both columns are unsigned, and MySQL refuses a result below zero.
     *
     * @param  Builder<ProductVariant>  $variants
     * @return Builder<ProductVariant>
     */
    public function narrow(Builder $variants, StockLevel $level): Builder
    {
        return match ($level) {
            StockLevel::OutOfStock => $variants
                ->whereRaw('product_variants.stock < product_variants.reserved_stock + product_variants.min_quantity'),
            StockLevel::LowStock => $variants
                ->whereRaw('product_variants.stock >= product_variants.reserved_stock + product_variants.min_quantity')
                ->whereRaw('product_variants.stock <= product_variants.reserved_stock + ?', [$this->threshold()]),
            StockLevel::InStock => $variants
                ->whereRaw('product_variants.stock >= product_variants.reserved_stock + product_variants.min_quantity')
                ->whereRaw('product_variants.stock > product_variants.reserved_stock + ?', [$this->threshold()]),
        };
    }

    /**
     * What is free to sell against the fewest a customer may buy: less than that
     * is out of stock, as in ProductVariant::isInStock().
     */
    public function forCounts(int $available, int $minQuantity): StockLevel
    {
        return $available < $minQuantity ? StockLevel::OutOfStock : $this->forAvailable($available);
    }

    private function forAvailable(int $available): StockLevel
    {
        return match (true) {
            $available <= 0 => StockLevel::OutOfStock,
            $available <= $this->threshold() => StockLevel::LowStock,
            default => StockLevel::InStock,
        };
    }
}
