<?php

declare(strict_types=1);

namespace Florex\Delivery\Actions;

use Florex\Delivery\Models\DeliverySlot;
use Florex\Delivery\Repositories\Admin\SlotAdminRepository;
use Florex\Delivery\Repositories\SlotRepository;
use Illuminate\Validation\ValidationException;

/**
 * Permanently deletes a delivery slot - only when no order uses it.
 *
 * An order names its slot (a restricting foreign key), and the slot's label
 * is what the customer was told. Any order blocks the delete and the admin is
 * offered switching the slot off instead, which stops new bookings and keeps
 * order history intact. Its empty booking counters go with it.
 */
class DeleteSlotAction
{
    public const string IN_USE = 'This slot is used by orders - switch it off instead.';

    public function __construct(
        private readonly SlotAdminRepository $admin,
        private readonly SlotRepository $slots,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(DeliverySlot $slot): void
    {
        if ($this->admin->isInUse($slot)) {
            throw ValidationException::withMessages(['delete' => self::IN_USE]);
        }

        $this->admin->delete($slot);

        $this->slots->forget();
    }
}
