<?php

declare(strict_types=1);

namespace Florex\Delivery\Actions;

use Florex\Delivery\Models\DeliveryStaff;
use Florex\Delivery\Repositories\DeliveryStaffRepository;
use Illuminate\Database\Eloquent\Collection;

/**
 * The delivery people an order can be given to now: active and available.
 */
class ListAssignableStaffAction
{
    public function __construct(private readonly DeliveryStaffRepository $staff) {}

    /**
     * @return Collection<int, DeliveryStaff>
     */
    public function handle(): Collection
    {
        return $this->staff->assignable();
    }
}
