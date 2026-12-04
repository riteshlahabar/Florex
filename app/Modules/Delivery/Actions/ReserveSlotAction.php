<?php

declare(strict_types=1);

namespace Florex\Delivery\Actions;

use Carbon\CarbonImmutable;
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
    public function __construct(private readonly SlotBookingRepository $bookings) {}

    /**
     * @throws SlotUnavailableException
     */
    public function handle(CarbonImmutable $date, DeliverySlot $slot): void
    {
        $booking = $this->bookings->lockForUpdate($date, $slot->id);

        if ($booking->booked_count >= $slot->capacity) {
            throw SlotUnavailableException::full($slot->label);
        }

        $this->bookings->increment($booking);
    }
}
