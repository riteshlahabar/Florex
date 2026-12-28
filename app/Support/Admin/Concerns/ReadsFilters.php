<?php

declare(strict_types=1);

namespace App\Support\Admin\Concerns;

use App\Support\Admin\TableQuery;
use App\Support\Dates;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

/**
 * Reads a list's filters, which arrive from the address bar and may hold
 * anything. What cannot be read is ignored, so the list does not empty while
 * somebody is typing a date.
 */
trait ReadsFilters
{
    /**
     * The `from` and `to` filters on a timestamp column; both days count whole.
     */
    private function filterBetweenDates(Builder $builder, TableQuery $query, string $column): void
    {
        $from = $this->dateFilter($query, 'from');
        if ($from !== null) {
            $builder->where($column, '>=', $from);
        }

        $to = $this->dateFilter($query, 'to');
        if ($to !== null) {
            $builder->where($column, '<', $to->addDay());
        }
    }

    private function dateFilter(TableQuery $query, string $key): ?CarbonImmutable
    {
        try {
            return Dates::parseDate($this->textFilter($query, $key));
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    private function textFilter(TableQuery $query, string $key): string
    {
        $value = $query->filter($key);

        return is_scalar($value) ? trim((string) $value) : '';
    }
}
