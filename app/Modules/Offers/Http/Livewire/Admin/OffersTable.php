<?php

declare(strict_types=1);

namespace Florex\Offers\Http\Livewire\Admin;

use App\Support\Admin\Column;
use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\DataTable;
use App\Support\Dates;
use Florex\Catalog\Data\CategorySelection;
use Florex\Catalog\Repositories\Admin\ProductAdminRepository;
use Florex\Offers\Enums\OfferSelectionType;
use Florex\Offers\Models\Offer;
use Florex\Offers\Repositories\Admin\OfferAdminRepository;

/**
 * The offer collections list - the Offers page of the shop.
 */
class OffersTable extends DataTable
{
    /** @var array<int, string> */
    public const HEADINGS = ['Title', 'Slug', 'Selection', 'Products (SKUs)', 'Category ids', 'Starts', 'Ends', 'Order', 'Status'];

    protected function columns(): array
    {
        return [
            Column::make('title', 'Offer')->sortable(),
            Column::make('selection_type', 'Shows')->sortable(),
            Column::make('window', 'Runs'),
            Column::make('sort_order', 'Order')->sortable()->numeric(),
            Column::make('status', 'Status'),
            Column::actions(),
        ];
    }

    protected function source(): TableSource
    {
        return app(OfferAdminRepository::class);
    }

    protected function rowView(): string
    {
        return 'admin.offers.rows.offer';
    }

    protected function filterOptions(): array
    {
        return [
            'selection' => ['label' => 'Shows', 'options' => [
                'manual' => 'Hand-picked', 'category' => 'Categories', 'newest' => 'Newest', 'featured' => 'Featured',
            ]],
            'status' => ['label' => 'Status', 'options' => [
                'active' => 'Active', 'inactive' => 'Inactive', 'expired' => 'Expired',
            ]],
        ];
    }

    protected function emptyMessage(): string
    {
        return 'No offers yet. An offer is a page of products under one banner - hand-picked, '
            .'from categories, or the newest or featured flowers.';
    }

    protected function searchPlaceholder(): string
    {
        return 'Search by title';
    }

    protected function exportRow(mixed $row): array
    {
        /** @var Offer $row */
        $config = $row->selection_config ?? [];

        return [
            $row->title,
            $row->slug,
            $row->selection_type->value,
            $row->selection_type === OfferSelectionType::Manual
                ? implode(', ', app(ProductAdminRepository::class)->skusFor(array_map('intval', $config['product_ids'] ?? [])))
                : null,
            $row->selection_type === OfferSelectionType::Category
                ? implode(', ', CategorySelection::fromConfig($config))
                : null,
            Dates::dateTime($row->starts_at),
            Dates::dateTime($row->ends_at),
            $row->sort_order,
            $row->is_active ? 'Active' : 'Inactive',
        ];
    }

    protected function exportHeadings(): array
    {
        return self::HEADINGS;
    }
}
