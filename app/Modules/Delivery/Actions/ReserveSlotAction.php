<?php

declare(strict_types=1);

namespace Florex\Delivery\Actions;

use Carbon\CarbonImmutable;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Delivery\Events\SlotNearCapacity;
use Florex\Delivery\Exceptions\SlotUnavailableException;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Delivery\Repositories\SlotBookingRepository;

/**
 * Rule 4, the part that must not race. Called inside the PlaceOrderAction
 * transaction.
 *
 * The counter row is locked before the capacity is read, so two simultaneous
 * checkouts serialise on that row and only one of them gets the last place.
 * Counting orders instead would let both pass the check.
 */
class ReserveSlotAction
{
    public function __construct(
        private readonly SlotBookingRepository $bookings,
        private readonly SettingsRepository $settings,
    ) {}

    /**
     * @throws SlotUnavailableException
     */
    public function handle(CarbonImmutable $date, DeliverySlot $slot): void
    {
        $booking = $this->bookings->lockForUpdate($date, $slot->id);

        if ($booking->booked_count >= $slot->capacity) {
            throw SlotUnavailableException::full($slot->label);
        }

        $before = $booking->booked_count;
        $this->bookings->increment($booking);

        if ($this->crossesNearFull($before, $before + 1, $slot->capacity)) {
            event(new SlotNearCapacity($slot, $date, $before + 1));
        }
    }

    /**
     * True only for the booking that takes the slot across the threshold, so
     * operations hears once per slot and date rather than on every order after.
     */
    private function crossesNearFull(int $before, int $after, int $capacity): bool
    {
        $percent = max(1, min(100, $this->settings->integer('delivery.near_full_percent', 80)));

        return $before * 100 < $capacity * $percent && $after * 100 >= $capacity * $percent;
    }
}
