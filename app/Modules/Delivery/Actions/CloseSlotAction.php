<?php

declare(strict_types=1);

namespace Florex\Delivery\Actions;

use DateTimeInterface;
use Florex\Delivery\Repositories\SlotBookingRepository;
use Florex\Delivery\Repositories\SlotClosureRepository;

/**
 * Stops one slot taking bookings on one date (BookingRules reads it). Orders
 * already booked in it are not touched: the returned count tells staff how many
 * to deal with by hand.
 */
final class CloseSlotAction
{
    public function __construct(
        private readonly SlotClosureRepository $closures,
        private readonly SlotBookingRepository $bookings,
    ) {}

    /**
     * @return int orders already booked in that slot on that date
     */
    public function handle(DateTimeInterface $date, int $slotId): int
    {
        $this->closures->close($date, $slotId);

        return $this->bookings->countsForDate($date)[$slotId] ?? 0;
    }
}
