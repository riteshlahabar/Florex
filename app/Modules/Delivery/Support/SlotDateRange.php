<?php

declare(strict_types=1);

namespace Florex\Delivery\Support;

use Carbon\CarbonInterface;
use Florex\Delivery\Models\DeliverySlot;

/**
 * Whether a slot runs on a delivery date: inside its `available_from` -
 * `available_until` range, both ends inclusive. A missing end is open, so a
 * slot with no range runs every day.
 *
 * Compared as Y-m-d strings: both sides are IST calendar dates, and a string
 * compare cannot be shifted by a timezone the way a moment compare can.
 */
final class SlotDateRange
{
    public static function covers(DeliverySlot $slot, CarbonInterface $date): bool
    {
        $day = $date->format('Y-m-d');
        $from = $slot->available_from?->format('Y-m-d');
        $until = $slot->available_until?->format('Y-m-d');

        return ($from === null || $day >= $from) && ($until === null || $day <= $until);
    }
}
