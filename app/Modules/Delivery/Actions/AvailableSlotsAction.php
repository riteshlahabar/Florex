<?php

declare(strict_types=1);

namespace Florex\Delivery\Actions;

use App\Support\Dates;
use Carbon\CarbonImmutable;
use Florex\Delivery\Data\DeliveryLimits;
use Florex\Delivery\Data\SlotAvailability;
use Florex\Delivery\Exceptions\DateNotEligibleException;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Delivery\Repositories\SlotBookingRepository;
use Florex\Delivery\Repositories\SlotRepository;

/**
 * Rule 4. Each active slot BookingRules allows on a date, with the places left,
 * read live from the counter. Caching availability would let two customers both
 * see the last place as free, so only the slot definitions come from cache.
 */
class AvailableSlotsAction
{
    public function __construct(
        private readonly SlotRepository $slots,
        private readonly SlotBookingRepository $bookings,
        private readonly LoadBookingRulesAction $rules,
    ) {}

    /**
     * @param  DeliveryLimits|null  $limits  the products' own rules; null for the shop's rules alone
     * @return array<int, SlotAvailability>
     *
     * @throws DateNotEligibleException
     */
    public function handle(CarbonImmutable $date, ?DeliveryLimits $limits = null): array
    {
        $date = $date->setTimezone(Dates::TIMEZONE)->startOfDay();
        $rules = $this->rules->handle($limits ?? DeliveryLimits::none(), $date);
        $rules->assertDate($date);
        $counts = $this->bookings->countsForDate($date);

        return $this->slots->active()
            ->filter(fn (DeliverySlot $slot): bool => $rules->slotRefusal($slot, $date) === null)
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
