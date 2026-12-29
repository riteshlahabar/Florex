<?php

declare(strict_types=1);

namespace Florex\Offers\Http\Livewire\Admin;

use App\Support\Admin\Column;
use App\Support\Admin\Reports\ReportTable;
use App\Support\Money;
use Florex\Admin\Enums\AdminAbility;
use Florex\Offers\Enums\CouponType;
use Florex\Offers\Repositories\Admin\CouponsReportRepository;
use Florex\Orders\Support\SaleRule;

/**
 * How much each coupon was used, what it cost and what it brought in. Every role
 * that manages coupons also sees sales; should that change, the money goes.
 */
class CouponsReport extends ReportTable
{
    protected function ability(): AdminAbility
    {
        return AdminAbility::ManageOffers;
    }

    protected function basis(): string
    {
        return 'By order date. '.($this->chosen('kind', SaleRule::kinds()) === SaleRule::TEST
            ? 'Test orders only: no money was taken for these.'
            : 'Sales only: a coupon on an unpaid, cancelled, refunded or test order is not counted.');
    }

    protected function columns(): array
    {
        return [
            Column::make('code', 'Coupon')->sortable(),
            Column::make('description', 'Description')->sortable(),
            Column::make('offer', 'Discount'),
            Column::make('sales_count', 'Orders')->sortable()->numeric(),
            Column::make('customers_count', 'Customers')->sortable()->numeric(),
            ...($this->maySeeMoney() ? [
                Column::make('discount_sum', 'Discount given')->sortable()->numeric(),
                Column::make('sales_sum', 'Sales with it')->sortable()->numeric(),
                Column::make('average_sum', 'Average order')->sortable()->numeric(),
            ] : []),
        ];
    }

    protected function moneyColumns(): array
    {
        return ['discount_sum', 'sales_sum', 'average_sum'];
    }

    protected function source(): CouponsReportRepository
    {
        return app(CouponsReportRepository::class);
    }

    protected function filterOptions(): array
    {
        return [
            ...$this->periodFilters(),
            'kind' => ['label' => 'Orders', 'required' => true, 'options' => SaleRule::kinds()],
        ];
    }

    protected function searchPlaceholder(): string
    {
        return 'Code or description';
    }

    protected function totals(): array
    {
        $sum = $this->source()->totals($this->tableQuery(), ['is_used', 'sales_count', 'discount_sum', 'sales_sum']);

        return [
            'Coupons used' => $sum['is_used'],
            'Orders with a coupon' => $sum['sales_count'],
            ...($this->maySeeMoney() ? [
                'Discount given' => Money::fromPaise($sum['discount_sum']),
                'Sales with a coupon' => Money::fromPaise($sum['sales_sum']),
            ] : []),
        ];
    }

    protected function cells(object $row): array
    {
        return [
            'code' => $row->code,
            'description' => $row->description,
            'offer' => $row->type === CouponType::Percent->value
                ? "{$row->value}% off"
                : Money::fromPaise((int) $row->value)->format().' off',
            'sales_count' => (int) $row->sales_count,
            'customers_count' => (int) $row->customers_count,
            ...($this->maySeeMoney() ? [
                'discount_sum' => Money::fromPaise((int) $row->discount_sum),
                'sales_sum' => Money::fromPaise((int) $row->sales_sum),
                'average_sum' => SaleRule::average((int) $row->sales_sum, (int) $row->sales_count),
            ] : []),
        ];
    }

    protected function links(object $row): array
    {
        return ['code' => route('admin.offers.coupons.edit', (int) $row->row_key)];
    }
}
