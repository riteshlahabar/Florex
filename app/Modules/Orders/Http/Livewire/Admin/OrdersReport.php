<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Livewire\Admin;

use App\Support\Admin\Column;
use App\Support\Admin\Reports\PeriodUnit;
use App\Support\Admin\Reports\ReportTable;
use Florex\Admin\Enums\AdminAbility;
use Florex\Orders\Repositories\Admin\Reports\OrdersReportRepository;
use Florex\Orders\Support\OrderStatusLabel;
use Florex\Orders\Support\SaleRule;

/**
 * Orders by status, order date or delivery date, with cancellations, failed
 * deliveries and repeat orders. No money: every role that reads orders may see it.
 */
class OrdersReport extends ReportTable
{
    private const array BY = [
        OrdersReportRepository::BY_STATUS => 'Status',
        OrdersReportRepository::BY_ORDER_DAY => 'Order day',
        OrdersReportRepository::BY_ORDER_MONTH => 'Order month',
        OrdersReportRepository::BY_DELIVERY_DAY => 'Delivery day',
    ];

    protected function ability(): AdminAbility
    {
        return AdminAbility::ViewOrders;
    }

    protected function basis(): string
    {
        $date = $this->by() === OrdersReportRepository::BY_DELIVERY_DAY ? 'By delivery date' : 'By order date';
        $kind = $this->chosen('kind', SaleRule::kinds()) === SaleRule::TEST
            ? 'Test orders only.'
            : 'Every order, paid or not, except test orders.';

        return "{$date}. {$kind} Statuses are as they are now. A repeat order is from a customer who had already paid for one before.";
    }

    protected function columns(): array
    {
        $byStatus = $this->by() === OrdersReportRepository::BY_STATUS;

        return [
            Column::make('row_key', self::BY[$this->by()])->sortable(),
            Column::make('orders_count', 'Orders')->sortable()->numeric(),
            ...($byStatus ? [] : [
                Column::make('open_count', 'In progress')->sortable()->numeric(),
                Column::make('delivered_count', 'Delivered')->sortable()->numeric(),
                Column::make('cancelled_count', 'Cancelled')->sortable()->numeric(),
                Column::make('expired_count', 'Not paid in time')->sortable()->numeric(),
            ]),
            Column::make('failed_count', 'With a failed delivery')->sortable()->numeric(),
            Column::make('repeat_count', 'Repeat orders')->sortable()->numeric(),
        ];
    }

    protected function source(): OrdersReportRepository
    {
        return app(OrdersReportRepository::class);
    }

    protected function filterOptions(): array
    {
        return [
            ...$this->periodFilters(),
            'by' => ['label' => 'Show by', 'required' => true, 'options' => self::BY],
            'kind' => ['label' => 'Orders', 'required' => true, 'options' => SaleRule::kinds()],
        ];
    }

    protected function totals(): array
    {
        $sum = $this->source()->totals($this->tableQuery(), [
            'orders_count', 'delivered_count', 'cancelled_count', 'expired_count', 'failed_count', 'repeat_count',
        ]);

        return [
            'Orders' => $sum['orders_count'],
            'Delivered' => $sum['delivered_count'],
            'Cancelled' => $sum['cancelled_count'],
            'Not paid in time' => $sum['expired_count'],
            'With a failed delivery' => $sum['failed_count'],
            'Repeat orders' => $sum['repeat_count'],
        ];
    }

    protected function cells(object $row): array
    {
        $key = (string) $row->row_key;

        return [
            'row_key' => match ($this->by()) {
                OrdersReportRepository::BY_STATUS => OrderStatusLabel::for($key),
                OrdersReportRepository::BY_ORDER_MONTH => PeriodUnit::Month->name($key),
                default => PeriodUnit::Day->name($key),
            },
            'orders_count' => (int) $row->orders_count,
            'open_count' => (int) $row->open_count,
            'delivered_count' => (int) $row->delivered_count,
            'cancelled_count' => (int) $row->cancelled_count,
            'expired_count' => (int) $row->expired_count,
            'failed_count' => (int) $row->failed_count,
            'repeat_count' => (int) $row->repeat_count,
        ];
    }

    private function by(): string
    {
        return $this->chosen('by', self::BY);
    }
}
