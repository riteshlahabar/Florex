<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Livewire\Admin;

use App\Support\Admin\Column;
use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\DataTable;
use Florex\Catalog\Enums\StockLevel;
use Florex\Catalog\Enums\VariantUnit;
use Florex\Catalog\Models\ProductVariant;
use Florex\Catalog\Repositories\Admin\StockAdminRepository;
use Florex\Catalog\Repositories\CategoryRepository;
use Florex\Catalog\Support\StockLevels;

/**
 * Stock of every variant. Export only: stock is changed on a variant's own page,
 * with a reason. A variant is added, switched off or deleted with its product.
 */
class StockTable extends DataTable
{
    protected function columns(): array
    {
        return [
            Column::make('product_name', 'Product')->sortable(),
            Column::make('sku', 'SKU')->sortable(),
            Column::make('stock', 'In stock')->sortable()->numeric(),
            Column::make('reserved_stock', 'Reserved')->sortable()->numeric(),
            Column::make('available_stock', 'Available')->sortable()->numeric(),
            Column::make('level', 'Stock level'),
            Column::actions(),
        ];
    }

    protected function source(): TableSource
    {
        return app(StockAdminRepository::class);
    }

    protected function rowView(): string
    {
        return 'admin.catalog.stock.rows.variant';
    }

    protected function filterOptions(): array
    {
        return [
            'level' => ['label' => 'Stock level', 'options' => StockLevel::options()],
            'category' => ['label' => 'Category', 'options' => app(CategoryRepository::class)->names()],
            'status' => ['label' => 'Variant', 'options' => ['active' => 'On sale', 'inactive' => 'Off sale']],
        ];
    }

    protected function emptyMessage(): string
    {
        return 'No variants yet. Add a product first; each of its variants is then listed here with its stock.';
    }

    protected function searchPlaceholder(): string
    {
        return 'Product, variant or SKU';
    }

    protected function exportHeadings(): array
    {
        return ['Product', 'Variant', 'SKU', 'Unit', 'In stock', 'Reserved', 'Available', 'Stock level', 'On sale'];
    }

    protected function exportRow(mixed $row): array
    {
        /** @var ProductVariant $row */
        return [
            $row->product?->name,
            $row->name,
            $row->sku,
            VariantUnit::of($row->unit)->label(),
            $row->stock,
            $row->reserved_stock,
            $row->availableStock(),
            app(StockLevels::class)->of($row)->label(),
            $row->is_active ? 'Yes' : 'No',
        ];
    }
}
