<?php

declare(strict_types=1);

namespace Florex\Delivery\Actions;

use Carbon\CarbonImmutable;
use Florex\Delivery\Exceptions\SlotUnavailableException;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Delivery\Repositories\SlotBookingRepository;

/**
 * Moves one booked place to another date or slot (rule 4). Called inside the
 * rescheduling transaction: a full new slot throws, and the old place is kept.
 *
 * Both counter rows are locked first, always in the same order (slot, then
 * date), so two orders swapping places cannot wait on each other. Slot comes
 * first because MySQL reaches a counter through its slot index.
 */
class MoveSlotBookingAction
{
    public function __construct(
        private readonly SlotBookingRepository $bookings,
        private readonly ReleaseSlotAction $release,
        private readonly ReserveSlotAction $reserve,
    ) {}

    /**
     * @throws SlotUnavailableException
     */
    public function handle(CarbonImmutable $fromDate, int $fromSlotId, CarbonImmutable $toDate, DeliverySlot $toSlot): void
    {
        // The same place: it is already held, even in a slot that is now full.
        if ($fromSlotId === $toSlot->id && $fromDate->format('Y-m-d') === $toDate->format('Y-m-d')) {
            return;
        }

        $places = [[$fromSlotId, $fromDate], [$toSlot->id, $toDate]];
        usort($places, fn (array $a, array $b): int => [$a[0], $a[1]->format('Y-m-d')] <=> [$b[0], $b[1]->format('Y-m-d')]);

        foreach ($places as [$slotId, $date]) {
            $this->bookings->lockForUpdate($date, $slotId);
        }

        $this->reserve->handle($toDate, $toSlot);
        $this->release->handle($fromDate, $fromSlotId);
    }
}
