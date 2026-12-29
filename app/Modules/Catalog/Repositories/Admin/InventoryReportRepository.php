<?php

declare(strict_types=1);

namespace Florex\Catalog\Repositories\Admin;

use App\Support\Admin\Reports\ReportSource;
use App\Support\Admin\TableQuery;
use Florex\Catalog\Enums\StockLevel;
use Florex\Catalog\Enums\StockMovementType;
use Florex\Catalog\Models\ProductVariant;
use Florex\Catalog\Support\StockLevels;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Each variant's stock over a range, added up from the stock history: what it
 * began with, what came in and went out, and what it ended with. The first and
 * the changes always add up to the last.
 */
class InventoryReportRepository extends ReportSource
{
    /** Taken out, so shown as a plain count. The history has them below zero. */
    private const array TAKEN_OUT = ['sold', 'damaged', 'written_off'];

    public function __construct(private readonly StockLevels $levels) {}

    /**
     * @return array<string, StockMovementType> column => the change it adds up
     */
    private static function changes(): array
    {
        return [
            'received' => StockMovementType::Received,
            'sold' => StockMovementType::Sold,
            'restocked' => StockMovementType::Restocked,
            'damaged' => StockMovementType::Damaged,
            'written_off' => StockMovementType::WrittenOff,
            'adjusted' => StockMovementType::Adjusted,
        ];
    }

    protected function rows(TableQuery $query): EloquentBuilder
    {
        $variants = ProductVariant::query()
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->leftJoinSub($this->history($query), 'history', 'history.product_variant_id', '=', 'product_variants.id')
            ->select([
                'product_variants.id as row_key', 'products.name as product_name', 'product_variants.name as variant_name',
                'product_variants.sku', 'categories.name as category_name', 'product_variants.stock', 'product_variants.reserved_stock',
                'product_variants.min_quantity',
            ]);

        foreach (['opening_stock', 'closing_stock', ...array_keys(self::changes())] as $figure) {
            $variants->selectRaw("coalesce(history.{$figure}, 0) as {$figure}");
        }

        $category = $this->text($query, 'category');
        if (ctype_digit($category)) {
            $variants->where('products.category_id', (int) $category);
        }

        $level = StockLevel::tryFrom($this->text($query, 'level'));

        return $level === null ? $variants : $this->levels->narrow($variants, $level);
    }

    protected function defaultOrder(TableQuery $query): array
    {
        return ['product_name' => 'asc', 'variant_name' => 'asc'];
    }

    protected function searchColumns(TableQuery $query): array
    {
        return ['product_name', 'variant_name', 'sku'];
    }

    /**
     * A variant's first count is part of what it began with, whichever day in the
     * range it was entered.
     */
    private function history(TableQuery $query): Builder
    {
        $period = $this->period($query);

        $history = DB::table('stock_movements')
            ->where('stock_movements.created_at', '<', $period->end())
            ->groupBy('stock_movements.product_variant_id')
            ->select('stock_movements.product_variant_id')
            ->selectRaw('sum(stock_change) as closing_stock')
            ->selectRaw(
                'sum(case when created_at < ? or type = ? then stock_change else 0 end) as opening_stock',
                [$period->start(), StockMovementType::Opening->value],
            );

        foreach (self::changes() as $figure => $type) {
            $change = in_array($figure, self::TAKEN_OUT, true) ? '-stock_change' : 'stock_change';

            $history->selectRaw(
                "sum(case when created_at >= ? and type = ? then {$change} else 0 end) as {$figure}",
                [$period->start(), $type->value],
            );
        }

        return $history;
    }
}
