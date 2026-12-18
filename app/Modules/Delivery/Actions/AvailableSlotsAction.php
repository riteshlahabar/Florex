<?php

declare(strict_types=1);

namespace Florex\Delivery\Actions;

use Carbon\CarbonImmutable;
use Florex\Delivery\Data\SlotAvailability;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Delivery\Repositories\SlotBookingRepository;
use Florex\Delivery\Repositories\SlotRepository;

/**
 * Rule 4. Each active slot that runs on a date (its date range covers it, or
 * it has none), with the places left, read live from the
 * counter. Caching availability would let two customers both see the last place
 * as free, so only the slot definitions come from cache.
 */
class AvailableSlotsAction
{
    public function __construct(
        private readonly SlotRepository $slots,
        private readonly SlotBookingRepository $bookings,
        private readonly ValidateDeliveryDateAction $validateDate,
    ) {}

    /**
     * @return array<int, SlotAvailability>
     */
    public function handle(CarbonImmutable $date): array
    {
        $date = $this->validateDate->handle($date);
        $counts = $this->bookings->countsForDate($date);

        return $this->slots->activeOn($date)
            ->map(fn (DeliverySlot $slot): SlotAvailability => new SlotAvailability(
                slotId: $slot->id,
                label: $slot->label,
                date: $date,
                capacity: $slot->capacity,
                bookedCount: $counts[$slot->id] ?? 0,
            ))
            ->values()
            ->all();
    }
}
