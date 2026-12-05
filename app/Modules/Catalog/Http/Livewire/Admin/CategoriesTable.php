<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Livewire\Admin;

use App\Support\Admin\Column;
use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\DataTable;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Repositories\CategoryRepository;

/**
 * The categories list.
 *
 * Reads as the taxonomy rather than as an alphabetical list: the repository's
 * default order puts a parent immediately before its own children, and the row
 * partial indents a child. Sorting by a column deliberately flattens that -
 * someone sorting by name wants names in order, not a tree.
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
            Column::make('slug', 'Slug')->sortable(),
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
                'options' => ['active' => 'Live', 'inactive' => 'Switched off'],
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
        return 'Search by name or slug';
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
            // Named rather than nested with an indent: a leading space in a
            // spreadsheet cell is invisible, so the hierarchy has to be a
            // value of its own.
            $row->parent?->name,
            $row->products_count,
            $row->sort_order,
            $row->show_in_menu ? 'Yes' : 'No',
            $row->is_active ? 'Live' : 'Switched off',
        ];
    }

    /**
     * The export carries the parent as a column of its own, which the screen
     * shows as an indent.
     *
     * @return array<int, string>
     */
    protected function exportHeadings(): array
    {
        return ['Category', 'Slug', 'Parent', 'Products', 'Order', 'In the menu', 'Status'];
    }
}
