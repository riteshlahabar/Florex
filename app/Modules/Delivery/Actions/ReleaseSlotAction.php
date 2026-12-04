<?php

declare(strict_types=1);

namespace Florex\Delivery\Actions;

use Carbon\CarbonImmutable;
use Florex\Delivery\Repositories\SlotBookingRepository;

/**
 * Gives a place back on payment failure, rejection and cancellation. Without
 * this, capacity leaks and slots look full when they are not.
 */
class ReleaseSlotAction
{
    public function __construct(private readonly SlotBookingRepository $bookings) {}

    public function handle(CarbonImmutable $date, int $slotId): void
    {
        $booking = $this->bookings->lockForUpdate($date, $slotId);

        $this->bookings->decrement($booking);
    }
}
