<?php

declare(strict_types=1);

namespace Florex\Delivery\Repositories;

use Florex\Delivery\Models\DeliveryStaff;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Read live, never cached: a person switched off must not be given an order.
 */
class DeliveryStaffRepository
{
    /**
     * The people an order can be given to now, by name.
     *
     * @return Collection<int, DeliveryStaff>
     */
    public function assignable(): Collection
    {
        return $this->assignableQuery()->orderBy('name')->orderBy('id')->get();
    }

    public function findAssignable(int $staffId): ?DeliveryStaff
    {
        return $this->assignableQuery()->whereKey($staffId)->first();
    }

    /**
     * Everyone, switched-off people too: past orders still name them.
     *
     * @return array<int, string> id => name and employee ID
     */
    public function allLabels(): array
    {
        return DeliveryStaff::query()
            ->orderBy('name')
            ->orderBy('id')
            ->get(['id', 'name', 'employee_code'])
            ->mapWithKeys(fn (DeliveryStaff $person): array => [$person->id => $person->label()])
            ->all();
    }

    /**
     * @return Builder<DeliveryStaff>
     */
    private function assignableQuery(): Builder
    {
        return DeliveryStaff::query()->where('is_active', true)->where('is_available', true);
    }
}
