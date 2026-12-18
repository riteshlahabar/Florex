<?php

declare(strict_types=1);

namespace Florex\Delivery\Actions;

use Florex\Delivery\Models\DeliverySlot;
use Florex\Delivery\Repositories\SlotRepository;
use Florex\Delivery\Support\SlotTimes;

/**
 * Adds or edits a delivery slot - rule 4's configuration.
 *
 * The label customers read and the order slots are listed in both follow from
 * the times, so neither is typed: whenever the times are saved, the label is
 * rewritten ("9 AM - 12 PM") and the slot is ordered by its start.
 *
 * Capacity is edited here, which is the lever for a busy weekend. Lowering it
 * below what is already booked is deliberately allowed: the places already
 * taken stay taken, and `ReserveSlotAction` simply stops offering new ones. The
 * alternative - refusing the edit - would leave an admin unable to stop the
 * bleeding on a slot they have oversold.
 *
 * Invalidates the cached slot list, so a new or changed slot appears at
 * checkout at once. `SlotRepository::findActive()` already reads live, so a
 * deactivated slot cannot be reserved regardless.
 */
class SaveSlotAction
{
    public function __construct(private readonly SlotRepository $slots) {}

    /**
     * @param  array{start_time?: string, end_time?: string, available_from?: string|null, available_until?: string|null, capacity?: int, is_active?: bool}  $attributes
     */
    public function handle(?DeliverySlot $slot, array $attributes): DeliverySlot
    {
        $slot ??= new DeliverySlot;

        if (isset($attributes['start_time'], $attributes['end_time'])) {
            $attributes['label'] = SlotTimes::label($attributes['start_time'], $attributes['end_time']);
            $attributes['sort_order'] = SlotTimes::sortOrder($attributes['start_time']);
        }

        $slot->fill($attributes)->save();

        $this->slots->forget();

        return $slot->refresh();
    }
}
