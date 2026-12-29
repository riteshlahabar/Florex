<?php

declare(strict_types=1);

namespace App\Support\Admin\Reports;

use App\Support\Dates;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use InvalidArgumentException;

/**
 * The days a report is about: IST calendar days, the first and the last one
 * included.
 */
final readonly class ReportPeriod
{
    /** What a report opens with, and what the dashboard's sales cover: today and the days before it. */
    public const int DEFAULT_DAYS = 30;

    private function __construct(
        public CarbonImmutable $from,
        public CarbonImmutable $to,
    ) {}

    public static function today(): self
    {
        return self::lastDays(1);
    }

    public static function lastDays(int $days = self::DEFAULT_DAYS): self
    {
        $today = Dates::today();

        return new self($today->subDays($days - 1), $today);
    }

    /**
     * A day that was left empty, or cannot be read, is filled in: the last day is
     * then today, the first one makes the usual number of days. A range typed the
     * wrong way round is turned round.
     */
    private static function between(?CarbonImmutable $from, ?CarbonImmutable $to): self
    {
        $to ??= Dates::today();
        $from ??= $to->subDays(self::DEFAULT_DAYS - 1);

        return $from->greaterThan($to) ? new self($to, $from) : new self($from, $to);
    }

    /**
     * The days in a report's `from` and `to` filters, which come from the address
     * bar and may hold anything.
     *
     * @param  array<string, mixed>  $filters
     */
    public static function fromFilters(array $filters): self
    {
        return self::between(self::day($filters['from'] ?? null), self::day($filters['to'] ?? null));
    }

    /**
     * Narrows a date or date-time column to these days. Both are stored on the IST
     * clock, so they are compared with the plain day; the end is "before the next
     * day", which keeps the whole last day.
     *
     * @template TBuilder of EloquentBuilder|QueryBuilder
     *
     * @param  TBuilder  $builder
     * @param  string|Expression  $column  a name or expression from code, never from a request
     * @return TBuilder
     */
    public function within(EloquentBuilder|QueryBuilder $builder, string|Expression $column): EloquentBuilder|QueryBuilder
    {
        return $builder->where($column, '>=', $this->start())->where($column, '<', $this->end());
    }

    /** The first day, as the database compares it. */
    public function start(): string
    {
        return $this->from->format('Y-m-d');
    }

    /** The day after the last one, as the database compares it. */
    public function end(): string
    {
        return $this->to->addDay()->format('Y-m-d');
    }

    /**
     * As the `from` and `to` filters of a report, for its first view and for links to it.
     *
     * @return array{from: string, to: string}
     */
    public function filters(): array
    {
        return ['from' => (string) Dates::date($this->from), 'to' => (string) Dates::date($this->to)];
    }

    public function label(): string
    {
        $filters = $this->filters();

        return $filters['from'] === $filters['to'] ? $filters['from'] : $filters['from'].' to '.$filters['to'];
    }

    private static function day(mixed $typed): ?CarbonImmutable
    {
        try {
            $day = is_string($typed) ? Dates::parseDate(trim($typed)) : null;
        } catch (InvalidArgumentException) {
            return null;
        }

        return $day !== null && $day->year >= 2000 && $day->year < 2100 ? $day : null;
    }
}
