<?php

declare(strict_types=1);

namespace Florex\Delivery\Actions;

use DateTimeInterface;
use Florex\Delivery\Models\DeliveryBlackoutDate;
use Florex\Delivery\Repositories\Admin\BlackoutDateAdminRepository;
use Florex\Delivery\Repositories\SlotBookingRepository;

/**
 * Close a date to deliveries, or change its reason.
 *
 * Blacking out a date stops new bookings for it (AvailableDatesAction and
 * ValidateDeliveryDateAction read the table). It does **not** touch orders
 * already booked on it - the returned count tells staff how many to deal
 * with by hand, rather than cancelling paid orders silently.
 */
final class SaveBlackoutDateAction
{
    public function __construct(
        private readonly BlackoutDateAdminRepository $blackouts,
        private readonly SlotBookingRepository $bookings,
    ) {}

    /**
     * @return int orders already booked on that date
     */
    public function handle(DateTimeInterface $date, ?string $reason): int
    {
        $existing = $this->blackouts->findByDate($date);
        $this->blackouts->save($existing, $date, $reason === '' ? null : $reason);

        return array_sum($this->bookings->countsForDate($date));
    }

    public function remove(DeliveryBlackoutDate $day): void
    {
        $this->blackouts->delete($day);
    }
}
