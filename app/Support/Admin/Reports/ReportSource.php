<?php

declare(strict_types=1);

namespace App\Support\Admin\Reports;

use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\TableQuery;
use App\Support\Database\LikeSearch;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;

/**
 * The repository behind a report. The database does the adding up: a subclass
 * gives one query with a row for each line of the report, and it is searched,
 * sorted, paged and exported as if it were a table.
 *
 * Every name and piece of SQL comes from code; what a request sends is only ever
 * a bound value or picks between names declared here.
 */
abstract class ReportSource implements TableSource
{
    /**
     * The lines of the report, each column under its own name.
     */
    abstract protected function rows(TableQuery $query): Builder|EloquentBuilder;

    /**
     * The order of a report nobody has sorted, as column => direction.
     *
     * @return array<string, string>
     */
    abstract protected function defaultOrder(TableQuery $query): array;

    /**
     * What tells two lines apart. Rows that tie on the sort need a fixed order, or
     * MySQL may repeat one on the next page and skip another.
     *
     * @return array<int, string>
     */
    protected function keyColumns(TableQuery $query): array
    {
        return ['row_key'];
    }

    /**
     * @return array<int, string>
     */
    protected function searchColumns(TableQuery $query): array
    {
        return [];
    }

    public function paginateForTable(TableQuery $query): LengthAwarePaginator
    {
        return $this->ordered($query)->paginate($query->perPage);
    }

    /**
     * One read of the finished lines; nothing is asked again for each of them.
     */
    public function cursorForTable(TableQuery $query): LazyCollection
    {
        return $this->ordered($query)->cursor();
    }

    /**
     * Columns added up over every line, not only the page shown, and how many
     * lines there are as `lines`.
     *
     * @param  array<int, string>  $columns
     * @return array<string, int>
     */
    public function totals(TableQuery $query, array $columns): array
    {
        $report = $this->lines($query)->selectRaw('count(*) as lines_count');

        foreach ($columns as $column) {
            $report->selectRaw("coalesce(sum({$column}), 0) as {$column}");
        }

        $row = $report->first();
        $totals = ['lines' => (int) ($row->lines_count ?? 0)];

        foreach ($columns as $column) {
            $totals[$column] = (int) ($row->{$column} ?? 0);
        }

        return $totals;
    }

    protected function period(TableQuery $query): ReportPeriod
    {
        return ReportPeriod::fromFilters($query->filters);
    }

    /**
     * A filter as text; '' when it was left alone or is not text.
     */
    protected function text(TableQuery $query, string $key): string
    {
        $value = $query->filter($key);

        return is_scalar($value) ? trim((string) $value) : '';
    }

    protected function driver(): string
    {
        return DB::connection()->getDriverName();
    }

    private function ordered(TableQuery $query): Builder
    {
        $report = $this->lines($query);

        $order = $query->sortColumn !== null
            ? [$query->sortColumn => $query->sortDirection]
            : $this->defaultOrder($query);

        foreach ($order as $column => $direction) {
            $report->orderBy($column, $direction);
        }

        foreach ($this->keyColumns($query) as $column) {
            if (! array_key_exists($column, $order)) {
                $report->orderBy($column);
            }
        }

        return $report;
    }

    private function lines(TableQuery $query): Builder
    {
        $report = DB::query()->fromSub($this->rows($query), 'report');
        $columns = $this->searchColumns($query);

        if ($query->hasSearch() && $columns !== []) {
            $report->where(function (Builder $match) use ($columns, $query): void {
                foreach ($columns as $column) {
                    LikeSearch::orWhere($match, $column, $query->searchTerm());
                }
            });
        }

        return $report;
    }
}
