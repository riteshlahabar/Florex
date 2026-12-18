<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Livewire\Admin;

use App\Support\Admin\Column;
use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\DataTable;
use Florex\Catalog\Models\Colour;
use Florex\Catalog\Repositories\ColourRepository;

/**
 * The colour list. Everything a table does - search, sort, page, export - is
 * DataTable's; this declares what a colour is.
 */
class ColoursTable extends DataTable
{
    /**
     * @return array<int, Column>
     */
    protected function columns(): array
    {
        return [
            Column::make('swatch', 'Colour'),
            Column::make('name', 'Name')->sortable(),
            Column::make('sort_order', 'Order')->sortable()->numeric(),
            Column::make('status', 'Status'),
            Column::actions(),
        ];
    }

    protected function source(): TableSource
    {
        return app(ColourRepository::class);
    }

    protected function rowView(): string
    {
        return 'admin.catalog.rows.colour';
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
        ];
    }

    protected function emptyMessage(): string
    {
        return 'No colours yet. These are the swatches in the shop\'s "Flower Colour" filter - '
            .'until one exists, that filter has nothing to offer.';
    }

    protected function searchPlaceholder(): string
    {
        return 'Search by name';
    }

    /**
     * @return array<int, string|int|float|null>
     */
    protected function exportRow(mixed $row): array
    {
        /** @var Colour $row */
        return [
            $row->name,
            $row->slug,
            $row->hex,
            $row->sort_order,
            $row->is_active ? 'Active' : 'Inactive',
        ];
    }

    /**
     * The file keeps the hex and slug the screen hides, so it imports back.
     *
     * @return array<int, string>
     */
    protected function exportHeadings(): array
    {
        return ['Colour', 'Slug', 'Hex', 'Order', 'Status'];
    }
}
