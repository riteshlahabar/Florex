<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Livewire\Admin;

use App\Support\Admin\Column;
use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\DataTable;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Repositories\Admin\SubCategoryAdminRepository;

/**
 * The sub-categories list, grouped by parent until a column is sorted.
 */
class SubCategoriesTable extends DataTable
{
    /**
     * @return array<int, Column>
     */
    protected function columns(): array
    {
        return [
            Column::make('name', 'Sub-category')->sortable(),
            Column::make('parent', 'Parent category')->sortable('parent_name'),
            Column::make('products_count', 'Products')->sortable()->numeric(),
            Column::make('sort_order', 'Order')->sortable()->numeric(),
            Column::make('status', 'Status'),
            Column::actions(),
        ];
    }

    protected function source(): TableSource
    {
        return app(SubCategoryAdminRepository::class);
    }

    protected function rowView(): string
    {
        return 'admin.catalog.rows.sub-category';
    }

    /**
     * @return array<string, array{label: string, options: array<string, string>}>
     */
    protected function filterOptions(): array
    {
        return [
            'parent' => [
                'label' => 'Parent category',
                'options' => app(SubCategoryAdminRepository::class)->parents(),
            ],
            'status' => [
                'label' => 'Status',
                'options' => ['active' => 'Active', 'inactive' => 'Inactive'],
            ],
        ];
    }

    protected function emptyMessage(): string
    {
        return 'No sub-categories yet. Add one to split a category into smaller groups.';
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
            $row->getAttribute('parent_name'),
            $row->products_count,
            $row->sort_order,
            $row->show_in_menu ? 'Yes' : 'No',
            $row->is_active ? 'Active' : 'Inactive',
        ];
    }

    /**
     * The columns CategoryImporter reads, so an exported file imports back.
     *
     * @return array<int, string>
     */
    protected function exportHeadings(): array
    {
        return ['Category', 'Slug', 'Parent', 'Products', 'Order', 'In the menu', 'Status'];
    }
}
