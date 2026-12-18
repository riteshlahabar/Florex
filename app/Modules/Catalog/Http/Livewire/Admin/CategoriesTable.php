<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Livewire\Admin;

use App\Support\Admin\Column;
use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\DataTable;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Repositories\CategoryRepository;

/**
 * The categories list: top-level only. Sub-categories have their own screen,
 * see SubCategoriesTable.
 */
class CategoriesTable extends DataTable
{
    /**
     * @return array<int, Column>
     */
    protected function columns(): array
    {
        return [
            Column::make('name', 'Category')->sortable(),
            Column::make('products_count', 'Products')->sortable()->numeric(),
            Column::make('sort_order', 'Order')->sortable()->numeric(),
            Column::make('menu', 'In the menu'),
            Column::make('status', 'Status'),
            Column::actions(),
        ];
    }

    protected function source(): TableSource
    {
        return app(CategoryRepository::class);
    }

    protected function rowView(): string
    {
        return 'admin.catalog.rows.category';
    }

    /**
     * @return array<string, array{label: string, options: array<string, string>}>
     */
    protected function filterOptions(): array
    {
        return [
            'status' => [
                'label' => 'Status',
                'options' => ['active' => 'Active', 'inactive' => 'Inactive'],
            ],
            'menu' => [
                'label' => 'Menu',
                'options' => ['shown' => 'In the menu', 'hidden' => 'Not in the menu'],
            ],
        ];
    }

    protected function emptyMessage(): string
    {
        return 'No categories yet. Categories are the shop navigation and every product '
            .'belongs to one, so this is the first thing to set up.';
    }

    protected function searchPlaceholder(): string
    {
        return 'Search by name';
    }

    /**
     * @return array<int, string|float|int|null>
     */
    protected function exportRow(mixed $row): array
    {
        /** @var Category $row */
        return [
            $row->name,
            $row->slug,
            // Always empty here. Kept so this file and the sub-categories file
            // share one set of columns and import the same way.
            null,
            $row->products_count,
            $row->sort_order,
            $row->show_in_menu ? 'Yes' : 'No',
            $row->is_active ? 'Active' : 'Inactive',
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function exportHeadings(): array
    {
        return ['Category', 'Slug', 'Parent', 'Products', 'Order', 'In the menu', 'Status'];
    }
}
