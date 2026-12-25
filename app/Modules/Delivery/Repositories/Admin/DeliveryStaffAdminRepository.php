<?php

declare(strict_types=1);

namespace Florex\Delivery\Repositories\Admin;

use App\Support\Admin\SimpleTableSource;
use App\Support\Admin\TableQuery;
use Florex\Delivery\Models\DeliveryStaff;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Every delivery person, switched off or not.
 *
 * @extends SimpleTableSource<DeliveryStaff>
 */
class DeliveryStaffAdminRepository extends SimpleTableSource
{
    protected function model(): string
    {
        return DeliveryStaff::class;
    }

    protected function searchColumns(): array
    {
        return ['name', 'employee_code', 'phone', 'assigned_area'];
    }

    protected function defaultOrder(Builder $builder): void
    {
        $builder->orderByDesc('is_active')->orderBy('name');
    }

    protected function applyFilters(Builder $builder, TableQuery $query): void
    {
        match ($query->filter('available')) {
            'yes' => $builder->where('is_available', true),
            'no' => $builder->where('is_available', false),
            default => null,
        };
    }

    public function findByCode(string $employeeCode): ?DeliveryStaff
    {
        return DeliveryStaff::query()->where('employee_code', $employeeCode)->first();
    }

    /**
     * Whether any order names this person: assigned now, assigned before, or on
     * a recorded delivery attempt.
     */
    public function isInUse(DeliveryStaff $person): bool
    {
        return DB::table('orders')->where('delivery_staff_id', $person->id)->exists()
            || DB::table('delivery_attempts')->where('delivery_staff_id', $person->id)->exists()
            || DB::table('delivery_assignments')
                ->where('from_staff_id', $person->id)
                ->orWhere('to_staff_id', $person->id)
                ->exists();
    }

    public function delete(DeliveryStaff $person): void
    {
        $person->delete();
    }
}
