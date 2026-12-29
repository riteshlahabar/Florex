<?php

declare(strict_types=1);

namespace Florex\Orders\Repositories\Admin\Reports;

use App\Support\Admin\Reports\PeriodUnit;
use App\Support\Admin\Reports\ReportSource;
use App\Support\Admin\TableQuery;
use Florex\Orders\Enums\DeliveryOutcome;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Support\SaleRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * What became of the orders placed, or due for delivery, in a range: every order,
 * paid or not, by its status now. Holds no money.
 */
class OrdersReportRepository extends ReportSource
{
    /** The ways to group; the first is what the report opens with. */
    public const string BY_STATUS = 'status';

    public const string BY_ORDER_DAY = 'day';

    public const string BY_ORDER_MONTH = 'month';

    public const string BY_DELIVERY_DAY = 'delivery';

    protected function rows(TableQuery $query): Builder
    {
        $by = $this->text($query, 'by');
        $kind = $this->text($query, 'kind');
        $dateColumn = $by === self::BY_DELIVERY_DAY ? 'orders.delivery_date' : 'orders.placed_at';

        $key = match ($by) {
            self::BY_ORDER_DAY, self::BY_DELIVERY_DAY => PeriodUnit::Day->sql($dateColumn, $this->driver()),
            self::BY_ORDER_MONTH => PeriodUnit::Month->sql($dateColumn, $this->driver()),
            default => 'orders.status',
        };

        $orders = DB::table('orders')
            ->selectRaw("{$key} as row_key")
            ->addSelect('orders.status')
            ->selectSub($this->failedAttempts(), 'failed_attempts')
            ->selectSub($this->earlierSales($kind), 'earlier_sales');

        $this->period($query)->within($orders, $dateColumn);
        SaleRule::only($orders, $kind);

        $in = fn (array $statuses): string => 'sum(case when status in ('.SaleRule::listed($statuses).') then 1 else 0 end)';

        return DB::query()->fromSub($orders, 'placed')
            ->groupBy('row_key')
            ->select('row_key')
            ->selectRaw('count(*) as orders_count')
            ->selectRaw($in(OrderStatus::inProgressStatuses()).' as open_count')
            ->selectRaw($in(OrderStatus::receivedStatuses()).' as delivered_count')
            ->selectRaw($in([OrderStatus::Cancelled, OrderStatus::Rejected]).' as cancelled_count')
            ->selectRaw($in([OrderStatus::Expired]).' as expired_count')
            ->selectRaw('sum(case when failed_attempts > 0 then 1 else 0 end) as failed_count')
            ->selectRaw('sum(case when earlier_sales > 0 then 1 else 0 end) as repeat_count');
    }

    protected function defaultOrder(TableQuery $query): array
    {
        return in_array($this->text($query, 'by'), [self::BY_ORDER_DAY, self::BY_ORDER_MONTH, self::BY_DELIVERY_DAY], true)
            ? ['row_key' => 'desc']
            : ['orders_count' => 'desc'];
    }

    private function failedAttempts(): Builder
    {
        return DB::table('delivery_attempts')
            ->selectRaw('count(*)')
            ->whereColumn('delivery_attempts.order_id', 'orders.id')
            ->where('delivery_attempts.outcome', DeliveryOutcome::Failed->value);
    }

    /**
     * Sales to the same customer before this order: more than none makes it a
     * repeat order.
     */
    private function earlierSales(string $kind): Builder
    {
        $earlier = DB::table('orders as earlier')
            ->selectRaw('count(*)')
            ->whereColumn('earlier.user_id', 'orders.user_id')
            ->whereColumn('earlier.id', '<', 'orders.id')
            ->whereRaw(SaleRule::isSale('earlier'));

        return SaleRule::only($earlier, $kind, 'earlier');
    }
}
