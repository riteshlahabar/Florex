<?php

declare(strict_types=1);

namespace Florex\Delivery\Actions;

use Florex\Delivery\Models\DeliveryStaff;

/**
 * Adds or edits a delivery person; also the row's Active / Inactive switch. A
 * new person is active. Switching someone off stops new assignments only: the
 * orders they already have stay with them until staff reassign them.
 */
class SaveDeliveryStaffAction
{
    /**
     * @param  array{employee_code?: string, name?: string, phone?: string, vehicle_details?: string|null, assigned_area?: string|null, is_available?: bool, is_active?: bool}  $attributes
     */
    public function handle(?DeliveryStaff $person, array $attributes): DeliveryStaff
    {
        $person ??= new DeliveryStaff;
        $person->fill($attributes)->save();

        return $person->refresh();
    }
}
