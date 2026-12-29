<?php

declare(strict_types=1);

namespace Florex\Delivery\Repositories;

use DateTimeInterface;
use Florex\Delivery\Models\DeliverySlotClosure;

/**
 * Read live, never from cache: a slot staff have just closed must stop taking
 * bookings at once.
 */
class SlotClosureRepository
{
    /**
     * The closures between two dates, both ends included.
     *
     * @return array<string, int> "yyyy-mm-dd:slot id" => closure id
     */
    public function betweenKeyed(DateTimeInterface $from, DateTimeInterface $to): array
    {
        return DeliverySlotClosure::query()
            ->whereDate('date', '>=', $from->format('Y-m-d'))
            ->whereDate('date', '<=', $to->format('Y-m-d'))
            ->get()
            ->mapWithKeys(fn (DeliverySlotClosure $closure): array => [
                $closure->date->format('Y-m-d').':'.$closure->delivery_slot_id => $closure->id,
            ])
            ->all();
    }

    /** Closing a closed slot again changes nothing. */
    public function close(DateTimeInterface $date, int $slotId): void
    {
        $day = $date->format('Y-m-d');

        if (DeliverySlotClosure::query()->whereDate('date', $day)->where('delivery_slot_id', $slotId)->doesntExist()) {
            DeliverySlotClosure::query()->create(['date' => $day, 'delivery_slot_id' => $slotId]);
        }
    }

    public function reopen(DeliverySlotClosure $closure): void
    {
        $closure->delete();
    }
}
