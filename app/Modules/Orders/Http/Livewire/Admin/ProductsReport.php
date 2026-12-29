<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Livewire\Admin;

use App\Support\Admin\Column;
use App\Support\Admin\Reports\ReportTable;
use App\Support\Money;
use Florex\Admin\Enums\AdminAbility;
use Florex\Catalog\Enums\VariantUnit;
use Florex\Orders\Repositories\Admin\Reports\ProductsReportRepository;
use Florex\Orders\Support\SaleRule;

/**
 * What sells, by product or category, best sellers first. The value is for the
 * roles that see sales; the others who manage products see quantities.
 */
class ProductsReport extends ReportTable
{
    private const array BY = [
        ProductsReportRepository::BY_PRODUCT => 'Product',
        ProductsReportRepository::BY_CATEGORY => 'Category',
    ];

    protected function ability(): AdminAbility
    {
        return AdminAbility::ManageCatalog;
    }

    protected function basis(): string
    {
        $kind = $this->chosen('kind', SaleRule::kinds()) === SaleRule::TEST
            ? 'Test orders only: no money was taken for these.'
            : 'Sales only: unpaid, cancelled, refunded and test orders are left out.';

        return "By order date. {$kind}"
            .($this->maySeeMoney() ? ' Items value is before coupon discount, delivery charge and tax.' : '')
            .' For low and out of stock, see the Inventory report.';
    }

    protected function columns(): array
    {
        return [
            ...($this->by() === ProductsReportRepository::BY_CATEGORY ? [
                Column::make('category_name', 'Category')->sortable(),
            ] : [
                Column::make('product_name', 'Product')->sortable(),
                Column::make('variant_name', 'Variant')->sortable(),
                Column::make('sku', 'SKU')->sortable(),
                Column::make('unit', 'Unit')->sortable(),
                Column::make('category_name', 'Category')->sortable(),
            ]),
            Column::make('quantity_sum', 'Quantity sold')->sortable()->numeric(),
            Column::make('orders_count', 'Orders')->sortable()->numeric(),
            ...($this->maySeeMoney() ? [Column::make('value_sum', 'Items value')->sortable()->numeric()] : []),
        ];
    }

    protected function moneyColumns(): array
    {
        return ['value_sum'];
    }

    protected function source(): ProductsReportRepository
    {
        return app(ProductsReportRepository::class);
    }

    protected function filterOptions(): array
    {
        return [
            ...$this->periodFilters(),
            'by' => ['label' => 'Show by', 'required' => true, 'options' => self::BY],
            'kind' => ['label' => 'Orders', 'required' => true, 'options' => SaleRule::kinds()],
        ];
    }

    protected function searchPlaceholder(): string
    {
        return $this->by() === ProductsReportRepository::BY_CATEGORY ? 'Category' : 'Product, variant, SKU or category';
    }

    protected function totals(): array
    {
        $sum = $this->source()->totals($this->tableQuery(), ['quantity_sum', 'value_sum']);

        return [
            $this->by() === ProductsReportRepository::BY_CATEGORY ? 'Categories sold' : 'Variants sold' => $sum['lines'],
            'Quantity sold' => $sum['quantity_sum'],
            ...($this->maySeeMoney() ? ['Items value' => Money::fromPaise($sum['value_sum'])] : []),
        ];
    }

    protected function cells(object $row): array
    {
        $value = Money::fromPaise((int) $row->value_sum);

        return [
            'product_name' => $row->product_name ?? null,
            'variant_name' => $row->variant_name ?? null,
            'sku' => $row->sku ?? null,
            'unit' => VariantUnit::of($row->unit ?? null)->label(),
            'category_name' => $row->category_name,
            'quantity_sum' => (int) $row->quantity_sum,
            'orders_count' => (int) $row->orders_count,
            ...($this->maySeeMoney() ? ['value_sum' => $value] : []),
        ];
    }

    private function by(): string
    {
        return $this->chosen('by', self::BY);
    }
}
