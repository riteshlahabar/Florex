<?php

declare(strict_types=1);

namespace Florex\Delivery\Actions;

use Florex\Delivery\Models\DeliveryStaff;
use Florex\Delivery\Repositories\DeliveryStaffRepository;
use Illuminate\Validation\ValidationException;

/**
 * The delivery person an order is about to be given to, refused when they are
 * switched off or not available - whatever the page offered a moment ago.
 */
class GetAssignableStaffAction
{
    public const string FIELD = 'delivery_staff_id';

    public function __construct(private readonly DeliveryStaffRepository $staff) {}

    /**
     * @throws ValidationException
     */
    public function handle(int $staffId): DeliveryStaff
    {
        return $this->staff->findAssignable($staffId) ?? throw ValidationException::withMessages([
            self::FIELD => 'Choose a delivery person who is active and available.',
        ]);
    }
}
