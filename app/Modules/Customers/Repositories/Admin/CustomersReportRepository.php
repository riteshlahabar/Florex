<?php

declare(strict_types=1);

namespace Florex\Customers\Repositories\Admin;

use App\Support\Admin\Reports\ReportSource;
use App\Support\Admin\TableQuery;
use Florex\Customers\Enums\ApprovalStatus;
use Florex\Orders\Support\SaleRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Customers who bought in a range, or customers who registered in it. A deleted
 * account keeps its emptied row, so its orders still count, under no name.
 */
class CustomersReportRepository extends ReportSource
{
    public const string BY_PURCHASE = 'purchases';

    public const string BY_REGISTRATION = 'registrations';

    protected function rows(TableQuery $query): Builder
    {
        return $this->registered($query) ? $this->newCustomers($query) : $this->buyers($query);
    }

    protected function defaultOrder(TableQuery $query): array
    {
        return $this->registered($query) ? ['registered_at' => 'desc'] : ['sales_count' => 'desc', 'last_sale_at' => 'desc'];
    }

    protected function searchColumns(TableQuery $query): array
    {
        return ['name', 'business_name', 'phone'];
    }

    /**
     * A repeat customer has more than one sale up to the end of the range, the
     * earlier ones included.
     */
    private function buyers(TableQuery $query): Builder
    {
        $period = $this->period($query);
        $inRange = 'case when orders.placed_at >= ? then';

        $sales = DB::table('orders')
            ->whereRaw(SaleRule::isSale())
            ->where('orders.placed_at', '<', $period->end())
            ->groupBy('orders.user_id')
            ->select('orders.user_id')
            ->selectRaw("sum({$inRange} 1 else 0 end) as sales_count", [$period->start()])
            ->selectRaw("sum({$inRange} orders.total_paise else 0 end) as sales_sum", [$period->start()])
            ->selectRaw('count(*) as sales_ever, max(orders.placed_at) as last_sale_at');

        SaleRule::only($sales, $this->text($query, 'kind'));

        return DB::query()->fromSub($sales, 'sales')
            ->join('users', 'users.id', '=', 'sales.user_id')
            ->where('sales.sales_count', '>', 0)
            ->select($this->customer())
            ->addSelect(['sales.sales_count', 'sales.sales_sum', 'sales.sales_ever', 'sales.last_sale_at'])
            ->selectRaw('case when sales.sales_ever > 1 then 1 else 0 end as is_repeat');
    }

    private function newCustomers(TableQuery $query): Builder
    {
        $sales = DB::table('orders')
            ->selectRaw('count(*)')
            ->whereColumn('orders.user_id', 'users.id')
            ->whereRaw(SaleRule::isSale());

        $customers = DB::table('users')
            ->select($this->customer())
            ->addSelect(['users.created_at as registered_at', 'users.approval_status', 'users.is_active', 'users.deleted_at'])
            ->selectSub(SaleRule::only($sales, $this->text($query, 'kind')), 'sales_ever')
            ->selectRaw(
                'case when users.deleted_at is null and users.approval_status = ? then 1 else 0 end as is_approved',
                [ApprovalStatus::Approved->value],
            )
            ->selectRaw(
                'case when users.deleted_at is null and users.approval_status = ? then 1 else 0 end as is_pending',
                [ApprovalStatus::Pending->value],
            );

        return $this->period($query)->within($customers, 'users.created_at');
    }

    /**
     * @return array<int, string>
     */
    private function customer(): array
    {
        return ['users.id as row_key', 'users.name', 'users.phone', 'users.customer_type', 'users.business_name'];
    }

    private function registered(TableQuery $query): bool
    {
        return $this->text($query, 'by') === self::BY_REGISTRATION;
    }
}
