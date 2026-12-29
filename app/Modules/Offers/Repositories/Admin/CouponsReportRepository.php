<?php

declare(strict_types=1);

namespace Florex\Offers\Repositories\Admin;

use App\Support\Admin\Reports\ReportSource;
use App\Support\Admin\TableQuery;
use Florex\Orders\Support\SaleRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Every coupon with the sales it was used on: how many, what it cost in discount
 * and what those orders came to. Coupons nobody used are listed with zeroes.
 */
class CouponsReportRepository extends ReportSource
{
    protected function rows(TableQuery $query): Builder
    {
        $sales = DB::table('orders')
            ->whereNotNull('orders.coupon_id')
            ->whereRaw(SaleRule::isSale())
            ->groupBy('orders.coupon_id')
            ->select('orders.coupon_id')
            ->selectRaw('count(*) as sales_count, count(distinct orders.user_id) as customers_count')
            ->selectRaw('sum(orders.discount_paise) as discount_sum, sum(orders.total_paise) as sales_sum');

        $this->period($query)->within($sales, 'orders.placed_at');
        SaleRule::only($sales, $this->text($query, 'kind'));

        $rows = DB::table('coupons')
            ->leftJoinSub($sales, 'sales', 'sales.coupon_id', '=', 'coupons.id')
            ->select(['coupons.id as row_key', 'coupons.code', 'coupons.description', 'coupons.type', 'coupons.value'])
            ->selectRaw('case when sales.sales_count > 0 then 1 else 0 end as is_used')
            // For sorting only: the screen works the average out to the paisa itself.
            ->selectRaw('coalesce(sales.sales_sum / sales.sales_count, 0) as average_sum');

        foreach (['sales_count', 'customers_count', 'discount_sum', 'sales_sum'] as $figure) {
            $rows->selectRaw("coalesce(sales.{$figure}, 0) as {$figure}");
        }

        return $rows;
    }

    protected function defaultOrder(TableQuery $query): array
    {
        return ['sales_count' => 'desc', 'code' => 'asc'];
    }

    protected function searchColumns(TableQuery $query): array
    {
        return ['code', 'description'];
    }
}
