<?php

declare(strict_types=1);

namespace Florex\Catalog\Repositories\Admin;

use App\Support\Admin\SimpleTableSource;
use App\Support\Admin\TableQuery;
use App\Support\Database\LikeSearch;
use Florex\Catalog\Enums\StockLevel;
use Florex\Catalog\Models\ProductVariant;
use Florex\Catalog\Support\StockLevels;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\LazyCollection;

/**
 * Every variant with its stock, for staff - those off sale too.
 *
 * @extends SimpleTableSource<ProductVariant>
 */
class StockAdminRepository extends SimpleTableSource
{
    private const int ROWS_PER_READ = 500;

    public function __construct(private readonly StockLevels $levels) {}

    /**
     * In batches: a cursor would ask for each row's product again.
     */
    public function cursorForTable(TableQuery $query): LazyCollection
    {
        return $this->forTable($query)->lazy(self::ROWS_PER_READ);
    }

    protected function model(): string
    {
        return ProductVariant::class;
    }

    protected function searchColumns(): array
    {
        return ['name', 'sku'];
    }

    protected function extendSearch(Builder $match, string $term): void
    {
        $match->orWhereHas('product', function (Builder $product) use ($term): void {
            $product->where(function (Builder $either) use ($term): void {
                LikeSearch::where($either, 'name', $term);
                LikeSearch::orWhere($either, 'sku', $term);
            });
        });
    }

    protected function statusColumn(): ?string
    {
        return 'is_active';
    }

    protected function defaultOrder(Builder $builder): void
    {
        $builder->orderBy('product_name')->orderBy('sort_order');
    }

    protected function applyFilters(Builder $builder, TableQuery $query): void
    {
        // The product's name and what is free to sell as columns, so the list can
        // be sorted by them. ProductVariant::availableStock() in SQL.
        $builder->select('product_variants.*')
            ->selectRaw('CASE WHEN stock > reserved_stock THEN stock - reserved_stock ELSE 0 END AS available_stock')
            ->withAggregate('product as product_name', 'name')
            ->with('product:id,name,is_active');

        $category = $query->filter('category');
        if (is_scalar($category)) {
            $builder->whereHas('product', fn (Builder $product) => $product->where('category_id', (int) $category));
        }

        $level = $query->filter('level');
        $this->filterByLevel($builder, is_string($level) ? StockLevel::tryFrom($level) : null);
    }

    /**
     * StockLevels::of() in SQL. Added up, never taken away: both columns are
     * unsigned, and MySQL refuses a result below zero.
     */
    private function filterByLevel(Builder $builder, ?StockLevel $level): void
    {
        match ($level) {
            StockLevel::OutOfStock => $builder->whereRaw('stock < reserved_stock + min_quantity'),
            StockLevel::LowStock => $builder->whereRaw('stock >= reserved_stock + min_quantity')
                ->whereRaw('stock <= reserved_stock + ?', [$this->levels->threshold()]),
            StockLevel::InStock => $builder->whereRaw('stock >= reserved_stock + min_quantity')
                ->whereRaw('stock > reserved_stock + ?', [$this->levels->threshold()]),
            null => null,
        };
    }
}
