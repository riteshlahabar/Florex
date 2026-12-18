<?php

declare(strict_types=1);

namespace Florex\Catalog\Repositories\Admin;

use App\Support\Admin\SimpleTableSource;
use App\Support\Admin\TableQuery;
use Florex\Catalog\Models\Category;
use Illuminate\Database\Eloquent\Builder;

/**
 * The admin Sub-categories list: every category that has a parent.
 *
 * `parent_name` is selected with each row, so it can be sorted on and the
 * export reads no extra query per row.
 *
 * @extends SimpleTableSource<Category>
 */
class SubCategoryAdminRepository extends SimpleTableSource
{
    /**
     * Parents that have sub-categories, for the filter.
     *
     * @return array<int, string>
     */
    public function parents(): array
    {
        return Category::query()->has('children')->orderBy('name')->pluck('name', 'id')->all();
    }

    protected function model(): string
    {
        return Category::class;
    }

    protected function searchColumns(): array
    {
        return ['name', 'slug'];
    }

    protected function applyFilters(Builder $builder, TableQuery $query): void
    {
        $builder
            ->whereNotNull('parent_id')
            ->withCount('products')
            ->withAggregate('parent', 'name')
            ->when($query->filter('parent') !== null, fn (Builder $rows) => $rows
                ->where('parent_id', (int) $query->filter('parent')));
    }

    protected function defaultOrder(Builder $builder): void
    {
        $builder->orderBy('parent_name')->orderBy('parent_id')->orderBy('sort_order');
    }
}
