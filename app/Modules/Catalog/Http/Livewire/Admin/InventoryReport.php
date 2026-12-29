<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Livewire\Admin;

use App\Support\Admin\Column;
use App\Support\Admin\Reports\ReportTable;
use Florex\Admin\Enums\AdminAbility;
use Florex\Catalog\Enums\StockLevel;
use Florex\Catalog\Repositories\Admin\InventoryReportRepository;
use Florex\Catalog\Repositories\CategoryRepository;
use Florex\Catalog\Support\StockLevels;

/**
 * Stock received, sold, damaged and adjusted, with the count before and after; the
 * stock level filter makes it the low-stock and out-of-stock report.
 */
class InventoryReport extends ReportTable
{
    /** Counts of the history, in the order they are shown. */
    private const array FIGURES = [
        'opening_stock' => 'Opening',
        'received' => 'Received',
        'sold' => 'Sold',
        'restocked' => 'Returned to stock',
        'damaged' => 'Damaged',
        'written_off' => 'Written off',
        'adjusted' => 'Adjusted',
        'closing_stock' => 'Closing',
    ];

    protected function ability(): AdminAbility
    {
        return AdminAbility::ManageStock;
    }

    protected function basis(): string
    {
        return 'By the date the stock changed, from the stock history; days before the history began show no stock. '
            .'Opening is the count before the first day, closing the count after the last. Test orders use stock too, so they '
            .'are included. The stock level is today\'s.';
    }

    protected function columns(): array
    {
        return [
            Column::make('product_name', 'Product')->sortable(),
            Column::make('variant_name', 'Variant')->sortable(),
            Column::make('sku', 'SKU')->sortable(),
            Column::make('category_name', 'Category')->sortable(),
            ...array_map(
                fn (string $key, string $label): Column => Column::make($key, $label)->sortable()->numeric(),
                array_keys(self::FIGURES),
                self::FIGURES,
            ),
            Column::make('level', 'Stock level now'),
        ];
    }

    protected function source(): InventoryReportRepository
    {
        return app(InventoryReportRepository::class);
    }

    protected function filterOptions(): array
    {
        return [
            ...$this->periodFilters(),
            'level' => ['label' => 'Stock level now', 'options' => StockLevel::options()],
            'category' => ['label' => 'Category', 'options' => app(CategoryRepository::class)->names()],
        ];
    }

    protected function searchPlaceholder(): string
    {
        return 'Product, variant or SKU';
    }

    protected function totals(): array
    {
        $sum = $this->source()->totals($this->tableQuery(), ['received', 'sold', 'restocked', 'damaged', 'written_off', 'closing_stock']);

        return [
            'Received' => $sum['received'],
            'Sold' => $sum['sold'],
            'Returned to stock' => $sum['restocked'],
            'Damaged' => $sum['damaged'],
            'Written off' => $sum['written_off'],
            'Closing' => $sum['closing_stock'],
        ];
    }

    protected function cells(object $row): array
    {
        $figures = [];

        foreach (array_keys(self::FIGURES) as $key) {
            $figures[$key] = (int) $row->{$key};
        }

        return [
            'product_name' => $row->product_name,
            'variant_name' => $row->variant_name,
            'sku' => $row->sku,
            'category_name' => $row->category_name,
            ...$figures,
            'level' => app(StockLevels::class)->forCounts((int) $row->stock - (int) $row->reserved_stock, (int) $row->min_quantity)->label(),
        ];
    }

    protected function links(object $row): array
    {
        return ['product_name' => route('admin.catalog.stock.show', (int) $row->row_key)];
    }
}
