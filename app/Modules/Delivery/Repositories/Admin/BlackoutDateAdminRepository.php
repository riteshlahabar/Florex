<?php

declare(strict_types=1);

namespace Florex\Delivery\Repositories\Admin;

use App\Support\Admin\SimpleTableSource;
use App\Support\Admin\TableQuery;
use App\Support\Dates;
use DateTimeInterface;
use Florex\Delivery\Models\DeliveryBlackoutDate;
use Illuminate\Database\Eloquent\Builder;

/**
 * Blackout dates - days FLOREX does not deliver at all.
 *
 * @extends SimpleTableSource<DeliveryBlackoutDate>
 */
class BlackoutDateAdminRepository extends SimpleTableSource
{
    protected function model(): string
    {
        return DeliveryBlackoutDate::class;
    }

    protected function searchColumns(): array
    {
        return ['reason'];
    }

    protected function statusColumn(): ?string
    {
        return null;
    }

    protected function defaultOrder(Builder $builder): void
    {
        $builder->orderBy('date');
    }

    protected function applyFilters(Builder $builder, TableQuery $query): void
    {
        $today = Dates::today()->format('Y-m-d');

        match ($query->filter('when')) {
            'upcoming' => $builder->where('date', '>=', $today),
            'past' => $builder->where('date', '<', $today),
            default => null,
        };
    }

    /**
     * Reasons keyed 'yyyy-mm-dd', for the calendar.
     *
     * @return array<string, string>
     */
    public function reasonsBetween(DateTimeInterface $from, DateTimeInterface $to): array
    {
        return DeliveryBlackoutDate::query()
            ->whereBetween('date', [$from->format('Y-m-d'), $to->format('Y-m-d')])
            ->get(['date', 'reason'])
            ->mapWithKeys(fn (DeliveryBlackoutDate $day): array => [$day->date->format('Y-m-d') => (string) $day->reason])
            ->all();
    }

    public function findByDate(DateTimeInterface $date): ?DeliveryBlackoutDate
    {
        return DeliveryBlackoutDate::query()->whereDate('date', $date->format('Y-m-d'))->first();
    }

    public function save(?DeliveryBlackoutDate $day, DateTimeInterface $date, ?string $reason): DeliveryBlackoutDate
    {
        $day ??= new DeliveryBlackoutDate;
        $day->fill(['date' => $date->format('Y-m-d'), 'reason' => $reason])->save();

        return $day;
    }

    public function delete(DeliveryBlackoutDate $day): void
    {
        $day->delete();
    }
}
