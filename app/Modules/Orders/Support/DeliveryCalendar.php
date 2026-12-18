<?php

declare(strict_types=1);

namespace Florex\Orders\Support;

use Carbon\CarbonImmutable;

/**
 * Lays the bookable delivery dates out as month grids for checkout's calendar.
 *
 * It decides nothing about which dates are bookable: that is
 * AvailableDatesAction's answer (lead time, booking window, blackouts), passed
 * in as ISO dates. This only places them on a Sunday-first month grid.
 */
final class DeliveryCalendar
{
    /** @var array<string, true> */
    private array $offered;

    /**
     * @param  array<int, string>  $offeredIsoDates  Y-m-d
     */
    public function __construct(array $offeredIsoDates)
    {
        $this->offered = array_fill_keys($offeredIsoDates, true);
    }

    /**
     * The months that hold at least one bookable date, as Y-m, in order.
     *
     * @return array<int, string>
     */
    public function months(): array
    {
        $months = array_map(static fn (string $iso): string => substr($iso, 0, 7), array_keys($this->offered));
        $months = array_values(array_unique($months));
        sort($months);

        return $months;
    }

    public function hasMonth(string $month): bool
    {
        return in_array($month, $this->months(), true);
    }

    /**
     * One month as weeks of seven cells; a cell outside the month is null.
     *
     * @return array{label: string, weeks: array<int, array<int, array{day: int, iso: string, offered: bool}|null>>}
     */
    public function month(string $month): array
    {
        $first = CarbonImmutable::createFromFormat('!Y-m', $month);
        $cells = array_fill(0, $first->dayOfWeek, null);

        for ($day = 1; $day <= $first->daysInMonth; $day++) {
            $iso = $first->setDay($day)->format('Y-m-d');
            $cells[] = ['day' => $day, 'iso' => $iso, 'offered' => isset($this->offered[$iso])];
        }

        $cells = array_pad($cells, (int) ceil(count($cells) / 7) * 7, null);

        return ['label' => $first->format('F Y'), 'weeks' => array_chunk($cells, 7)];
    }
}
