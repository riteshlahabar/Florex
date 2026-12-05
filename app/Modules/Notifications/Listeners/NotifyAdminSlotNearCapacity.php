<?php

declare(strict_types=1);

namespace Florex\Notifications\Listeners;

use App\Support\Dates;
use Florex\Delivery\Events\SlotNearCapacity;
use Florex\Notifications\Actions\SendAdminAlertAction;
use Florex\Notifications\Enums\NotificationEvent;

/**
 * A delivery slot on one date crossed the near-full threshold - time to raise
 * its capacity or let it sell out (rule 4).
 */
class NotifyAdminSlotNearCapacity
{
    public function __construct(private readonly SendAdminAlertAction $alertAdmin) {}

    public function handle(SlotNearCapacity $event): void
    {
        $this->alertAdmin->handle(
            NotificationEvent::AdminSlotNearCapacity,
            [
                'delivery_date' => (string) Dates::date($event->date),
                'delivery_slot' => (string) $event->slot->label,
                'booked' => (string) $event->bookedCount,
                'capacity' => (string) $event->slot->capacity,
            ],
            reference: 'slot:'.$event->slot->getKey().':'.$event->date->format('Y-m-d'),
        );
    }
}
