<?php

declare(strict_types=1);

namespace Florex\Orders\Repositories\Admin\Reports;

use App\Support\Admin\Reports\PeriodUnit;
use App\Support\Admin\Reports\ReportSource;
use App\Support\Admin\TableQuery;
use Florex\Orders\Support\SaleRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Sales by day, week, month or year of the order: how many, what they came to and
 * how that is made up, and beside it what was paid and given back.
 */
class SalesReportRepository extends ReportSource
{
    public static function unit(string $chosen): PeriodUnit
    {
        return PeriodUnit::tryFrom($chosen) ?? PeriodUnit::Day;
    }

    protected function rows(TableQuery $query): Builder
    {
        $unit = self::unit($this->text($query, 'by'));

        $paid = DB::table('orders')
            ->selectRaw($unit->sql('orders.placed_at', $this->driver()).' as row_key')
            ->selectRaw('case when '.SaleRule::isSale().' then 1 else 0 end as is_sale')
            ->addSelect(['subtotal_paise', 'discount_paise', 'delivery_charge_paise', 'tax_paise', 'total_paise'])
            ->whereRaw('('.SaleRule::isSale().' or '.SaleRule::isGivenBack().')');

        $this->period($query)->within($paid, 'orders.placed_at');
        SaleRule::only($paid, $this->text($query, 'kind'));

        $sold = fn (string $column): string => "sum(case when is_sale = 1 then {$column} else 0 end)";

        return DB::query()->fromSub($paid, 'paid')
            ->groupBy('row_key')
            ->select('row_key')
            ->selectRaw('sum(is_sale) as sales_count')
            ->selectRaw($sold('subtotal_paise').' as items_sum')
            ->selectRaw($sold('discount_paise').' as discount_sum')
            ->selectRaw($sold('delivery_charge_paise').' as delivery_sum')
            ->selectRaw($sold('tax_paise').' as tax_sum')
            ->selectRaw($sold('total_paise').' as sales_sum')
            // For sorting only: the screen works the average out to the paisa itself.
            ->selectRaw('case when sum(is_sale) > 0 then '.$sold('total_paise').' / sum(is_sale) else 0 end as average_sum')
            ->selectRaw('count(*) - sum(is_sale) as back_count')
            ->selectRaw('sum(case when is_sale = 1 then 0 else total_paise end) as back_sum');
    }

    protected function defaultOrder(TableQuery $query): array
    {
        return ['row_key' => 'desc'];
    }
}
