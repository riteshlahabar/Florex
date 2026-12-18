<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Livewire\Admin;

use App\Support\Admin\Column;
use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\DataTable;
use Florex\Catalog\Actions\GetDisplayPriceAction;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Repositories\Admin\CategoryPathRepository;
use Florex\Catalog\Repositories\Admin\ProductAdminRepository;

/**
 * The products list.
 *
 * The price column goes through `GetDisplayPriceAction`, not through a local
 * "first variant" lookup. That Action is the single definition of which variant
 * a product quotes - the default one, or the cheapest active one - and the
 * project already paid for a second implementation of it once: the storefront
 * grid and the API quoted different prices for the same flower. A panel that
 * quotes a third number is worse, because it is the number staff would believe.
 */
class ProductsTable extends DataTable
{
    /**
     * @return array<int, Column>
     */
    protected function columns(): array
    {
        return [
            Column::make('name', 'Product')->sortable('products.name'),
            Column::make('sku', 'SKU')->sortable('products.sku'),
            Column::make('category', 'Category'),
            Column::make('price', 'Price')->numeric(),
            Column::make('rating', 'Rating')->sortable('products.rating_avg')->numeric(),
            Column::make('status', 'Status'),
            Column::actions(),
        ];
    }

    protected function source(): TableSource
    {
        return app(ProductAdminRepository::class);
    }

    protected function rowView(): string
    {
        return 'admin.catalog.rows.product';
    }

    /**
     * @return array<string, array{label: string, options: array<string, string>}>
     */
    protected function filterOptions(): array
    {
        return [
            'category' => [
                'label' => 'Category',
                'options' => app(CategoryPathRepository::class)->fullNames(),
            ],
            // In a category that has sub-categories, so it cannot be saved
            // until one is chosen. The Sub-categories notice links here.
            'placement' => [
                'label' => 'Sub-category',
                'options' => ['missing' => 'Needs choosing'],
            ],
            'status' => [
                'label' => 'Status',
                'options' => ['active' => 'Active', 'inactive' => 'Inactive'],
            ],
            'featured' => [
                'label' => 'Featured',
                'options' => ['featured' => 'Featured', 'plain' => 'Not featured'],
            ],
            // The filter worth having: a product with no active variant has no
            // price, so the shop shows it as unavailable and nothing says why.
            'sellable' => [
                'label' => 'Buyable',
                'options' => ['yes' => 'Has a live price', 'no' => 'No live price'],
            ],
        ];
    }

    protected function emptyMessage(): string
    {
        return 'No products yet. A product needs a category and at least one active variant '
            .'before a customer can buy it - the price lives on the variant.';
    }

    protected function searchPlaceholder(): string
    {
        return 'Search by name or SKU - a variant SKU works too';
    }

    /**
     * @return array<int, string|int|float|null>
     */
    protected function exportRow(mixed $row): array
    {
        /** @var Product $row */
        $price = app(GetDisplayPriceAction::class)->handle($row);

        return [
            $row->name,
            $row->sku,
            $row->category?->fullName(),
            // Rupees in the export, not paise: a spreadsheet column of 79500
            // is a number someone will read as rupees.
            $price?->price->rupees(),
            $price?->mrp?->rupees(),
            // The displayed variant's count. Read-only here for the same reason
            // the prices are: a product row cannot say which variant a number
            // belongs to, and stock lives on the variant.
            $price?->variant->stock,
            $row->rating_count > 0 ? (float) $row->rating_avg : null,
            $row->is_featured ? 'Yes' : 'No',
            $row->is_active ? 'Active' : 'Inactive',
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function exportHeadings(): array
    {
        return ['Product', 'SKU', 'Category', 'Price (INR)', 'MRP (INR)', 'In stock', 'Rating', 'Featured', 'Status'];
    }
}
