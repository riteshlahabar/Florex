<?php

declare(strict_types=1);

namespace App\Support\Admin;

use App\Support\Admin\Contracts\TableSource;
use App\Support\Database\LikeSearch;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\LazyCollection;

/**
 * The common shape of an admin list's repository: search a few columns,
 * filter on an on/off flag, fall back to the screen's own order.
 *
 * Every name here - model, columns, flag - is declared in code by the
 * subclass. Nothing from the request reaches a column position except the
 * sort, which DataTable has already matched against the screen's own Column
 * list.
 *
 * @template TModel of Model
 */
abstract class SimpleTableSource implements TableSource
{
    /**
     * @return class-string<TModel>
     */
    abstract protected function model(): string;

    /**
     * @return array<int, string>
     */
    abstract protected function searchColumns(): array;

    /**
     * The boolean column behind a `status` filter of `active`/`inactive`.
     */
    protected function statusColumn(): ?string
    {
        return 'is_active';
    }

    /**
     * @param  Builder<TModel>  $builder
     */
    protected function defaultOrder(Builder $builder): void
    {
        $builder->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Screen-specific filters beyond status.
     *
     * @param  Builder<TModel>  $builder
     */
    protected function applyFilters(Builder $builder, TableQuery $query): void {}

    /**
     * Extra ways a row can match the search, added with `orWhere*`.
     *
     * @param  Builder<TModel>  $match
     */
    protected function extendSearch(Builder $match, string $term): void {}

    public function paginateForTable(TableQuery $query): LengthAwarePaginator
    {
        return $this->forTable($query)->paginate($query->perPage);
    }

    public function cursorForTable(TableQuery $query): LazyCollection
    {
        return $this->forTable($query)->cursor();
    }

    /**
     * How many rows the list shows for these filters, so that a figure linking to
     * the list always matches it.
     */
    public function countForTable(TableQuery $query): int
    {
        return $this->forTable($query)->toBase()->getCountForPagination();
    }

    /**
     * @return Builder<TModel>
     */
    protected function forTable(TableQuery $query): Builder
    {
        $builder = ($this->model())::query();

        if ($query->hasSearch()) {
            $term = $query->searchTerm();
            $builder->where(function (Builder $match) use ($term): void {
                foreach ($this->searchColumns() as $column) {
                    LikeSearch::orWhere($match, $column, $term);
                }

                $this->extendSearch($match, $term);
            });
        }

        $status = $query->filter('status');
        if ($status !== null && $this->statusColumn() !== null) {
            $builder->where($this->statusColumn(), $status === 'active');
        }

        $this->applyFilters($builder, $query);

        if ($query->sortColumn !== null) {
            $builder->orderBy($query->sortColumn, $query->sortDirection);
        } else {
            $this->defaultOrder($builder);
        }

        // Rows that tie on the sort need a fixed order, or MySQL may repeat
        // one on the next page and skip another.
        return $builder->orderBy($builder->qualifyColumn('id'));
    }
}
