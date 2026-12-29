<?php

declare(strict_types=1);

namespace Florex\Orders\Repositories\Admin\Reports;

use App\Support\Admin\Reports\ReportSource;
use App\Support\Admin\TableQuery;
use Florex\Orders\Support\SaleRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * What was sold, by variant or by category, under the names they have now. The
 * value is the order lines' own: before coupon discount, delivery and tax, which
 * belong to a whole order.
 */
class ProductsReportRepository extends ReportSource
{
    public const string BY_PRODUCT = 'product';

    public const string BY_CATEGORY = 'category';

    protected function rows(TableQuery $query): Builder
    {
        return $this->text($query, 'by') === self::BY_CATEGORY ? $this->byCategory($query) : $this->byVariant($query);
    }

    protected function defaultOrder(TableQuery $query): array
    {
        return ['quantity_sum' => 'desc'];
    }

    protected function searchColumns(TableQuery $query): array
    {
        return $this->text($query, 'by') === self::BY_CATEGORY
            ? ['category_name']
            : ['product_name', 'variant_name', 'sku', 'category_name'];
    }

    private function byVariant(TableQuery $query): Builder
    {
        $sold = $this->soldItems($query)
            ->groupBy('order_items.product_variant_id')
            ->select('order_items.product_variant_id');

        return DB::query()->fromSub($this->figures($sold), 'sold')
            ->join('product_variants', 'product_variants.id', '=', 'sold.product_variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->select([
                'sold.product_variant_id as row_key', 'products.name as product_name', 'product_variants.name as variant_name',
                'product_variants.sku', 'product_variants.unit', 'categories.name as category_name',
                'sold.quantity_sum', 'sold.orders_count', 'sold.value_sum',
            ]);
    }

    private function byCategory(TableQuery $query): Builder
    {
        $sold = $this->soldItems($query)
            ->join('product_variants', 'product_variants.id', '=', 'order_items.product_variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->groupBy('products.category_id')
            ->select('products.category_id');

        return DB::query()->fromSub($this->figures($sold), 'sold')
            ->leftJoin('categories', 'categories.id', '=', 'sold.category_id')
            ->select([
                'sold.category_id as row_key', 'categories.name as category_name',
                'sold.quantity_sum', 'sold.orders_count', 'sold.value_sum',
            ]);
    }

    private function soldItems(TableQuery $query): Builder
    {
        $items = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereRaw(SaleRule::isSale());

        $this->period($query)->within($items, 'orders.placed_at');

        return SaleRule::only($items, $this->text($query, 'kind'));
    }

    private function figures(Builder $sold): Builder
    {
        return $sold->selectRaw('sum(order_items.quantity) as quantity_sum')
            ->selectRaw('count(distinct order_items.order_id) as orders_count')
            ->selectRaw('sum(order_items.line_total_paise) as value_sum');
    }
}
