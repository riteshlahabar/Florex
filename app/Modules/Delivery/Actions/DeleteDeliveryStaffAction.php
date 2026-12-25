<?php

declare(strict_types=1);

namespace Florex\Delivery\Actions;

use Florex\Delivery\Models\DeliveryStaff;
use Florex\Delivery\Repositories\Admin\DeliveryStaffAdminRepository;
use Illuminate\Validation\ValidationException;

/**
 * Permanently deletes a delivery person - only when no order names them, now or
 * in its history. Otherwise the admin is offered switching them off, which
 * keeps who delivered what.
 */
class DeleteDeliveryStaffAction
{
    public const string IN_USE = 'This person is on one or more orders - switch them off instead.';

    public function __construct(private readonly DeliveryStaffAdminRepository $staff) {}

    /**
     * @throws ValidationException
     */
    public function handle(DeliveryStaff $person): void
    {
        if ($this->staff->isInUse($person)) {
            throw ValidationException::withMessages(['delete' => self::IN_USE]);
        }

        $this->staff->delete($person);
    }
}
