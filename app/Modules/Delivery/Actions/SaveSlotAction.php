<?php

declare(strict_types=1);

namespace Florex\Delivery\Actions;

use Florex\Delivery\Models\DeliverySlot;
use Florex\Delivery\Repositories\SlotRepository;

/**
 * Adds or edits a delivery slot - rule 4's configuration.
 *
 * Capacity is edited here, which is the lever for a busy weekend. Lowering it
 * below what is already booked is deliberately allowed: the places already
 * taken stay taken, and `ReserveSlotAction` simply stops offering new ones. The
 * alternative - refusing the edit - would leave an admin unable to stop the
 * bleeding on a slot they have oversold.
 *
 * Invalidates the cached slot list, so a new or retitled slot appears at
 * checkout at once. `SlotRepository::findActive()` already reads live, so a
 * deactivated slot cannot be reserved regardless.
 */
class SaveSlotAction
{
    public function __construct(private readonly SlotRepository $slots) {}

    /**
     * @param  array{label: string, start_time: string, end_time: string, capacity: int, sort_order?: int, is_active?: bool}  $attributes
     */
    public function handle(?DeliverySlot $slot, array $attributes): DeliverySlot
    {
        $slot ??= new DeliverySlot;

        $slot->fill($attributes)->save();

        $this->slots->forget();

        return $slot->refresh();
    }
}
