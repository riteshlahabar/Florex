<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Livewire\Admin;

use App\Support\Admin\Column;
use App\Support\Admin\Reports\PeriodUnit;
use App\Support\Admin\Reports\ReportTable;
use App\Support\Money;
use Florex\Admin\Enums\AdminAbility;
use Florex\Orders\Repositories\Admin\Reports\SalesReportRepository;
use Florex\Orders\Support\SaleRule;

/**
 * Daily, weekly, monthly and yearly sales with discounts and tax.
 */
class SalesReport extends ReportTable
{
    protected function ability(): AdminAbility
    {
        return AdminAbility::ViewSales;
    }

    protected function basis(): string
    {
        return $this->chosen('kind', SaleRule::kinds()) === SaleRule::TEST
            ? 'By order date. Test orders only: no money was taken for these.'
            : 'By order date. A sale is an order that was paid and not given back, at its full total: items less discount, '
                .'plus delivery and tax. Cancelled orders and refunds are only in the "Paid and given back" columns. Unpaid '
                .'and test orders are left out.';
    }

    protected function columns(): array
    {
        return [
            Column::make('row_key', $this->unit()->label())->sortable(),
            Column::make('sales_count', 'Sales')->sortable()->numeric(),
            Column::make('items_sum', 'Items')->sortable()->numeric(),
            Column::make('discount_sum', 'Discount')->sortable()->numeric(),
            Column::make('delivery_sum', 'Delivery charge')->sortable()->numeric(),
            Column::make('tax_sum', 'Tax')->sortable()->numeric(),
            Column::make('sales_sum', 'Total sales')->sortable()->numeric(),
            Column::make('average_sum', 'Average order')->sortable()->numeric(),
            Column::make('back_count', 'Orders given back')->sortable()->numeric(),
            Column::make('back_sum', 'Paid and given back')->sortable()->numeric(),
        ];
    }

    protected function moneyColumns(): array
    {
        return ['items_sum', 'discount_sum', 'delivery_sum', 'tax_sum', 'sales_sum', 'average_sum', 'back_sum'];
    }

    protected function source(): SalesReportRepository
    {
        return app(SalesReportRepository::class);
    }

    protected function filterOptions(): array
    {
        return [
            ...$this->periodFilters(),
            'by' => ['label' => 'Show by', 'required' => true, 'options' => PeriodUnit::options()],
            'kind' => ['label' => 'Orders', 'required' => true, 'options' => SaleRule::kinds()],
        ];
    }

    protected function totals(): array
    {
        $sum = $this->source()->totals($this->tableQuery(), ['sales_count', 'sales_sum', 'discount_sum', 'tax_sum', 'back_sum']);

        return [
            'Sales' => $sum['sales_count'],
            'Total sales' => Money::fromPaise($sum['sales_sum']),
            'Average order' => SaleRule::average($sum['sales_sum'], $sum['sales_count']),
            'Discount' => Money::fromPaise($sum['discount_sum']),
            'Tax' => Money::fromPaise($sum['tax_sum']),
            'Paid and given back' => Money::fromPaise($sum['back_sum']),
        ];
    }

    protected function cells(object $row): array
    {
        return [
            'row_key' => $this->unit()->name((string) $row->row_key),
            'sales_count' => (int) $row->sales_count,
            'items_sum' => Money::fromPaise((int) $row->items_sum),
            'discount_sum' => Money::fromPaise((int) $row->discount_sum),
            'delivery_sum' => Money::fromPaise((int) $row->delivery_sum),
            'tax_sum' => Money::fromPaise((int) $row->tax_sum),
            'sales_sum' => Money::fromPaise((int) $row->sales_sum),
            'average_sum' => SaleRule::average((int) $row->sales_sum, (int) $row->sales_count),
            'back_count' => (int) $row->back_count,
            'back_sum' => Money::fromPaise((int) $row->back_sum),
        ];
    }

    private function unit(): PeriodUnit
    {
        return SalesReportRepository::unit($this->chosen('by', PeriodUnit::options()));
    }
}
