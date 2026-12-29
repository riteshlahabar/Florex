<?php

declare(strict_types=1);

namespace Florex\Delivery\Repositories;

use DateTimeInterface;
use Florex\Delivery\Models\DeliveryBlackoutDate;

class BlackoutDateRepository
{
    /**
     * Blacked-out dates in a window, as yyyy-mm-dd keys for cheap lookup.
     *
     * @return array<string, true>
     */
    public function betweenKeyed(DateTimeInterface $from, DateTimeInterface $to): array
    {
        return DeliveryBlackoutDate::query()
            ->whereDate('date', '>=', $from->format('Y-m-d'))
            ->whereDate('date', '<=', $to->format('Y-m-d'))
            ->pluck('date')
            ->mapWithKeys(fn ($date): array => [$date->format('Y-m-d') => true])
            ->all();
    }

    public function isBlackedOut(DateTimeInterface $date): bool
    {
        return DeliveryBlackoutDate::query()
            ->whereDate('date', $date->format('Y-m-d'))
            ->exists();
    }
}
