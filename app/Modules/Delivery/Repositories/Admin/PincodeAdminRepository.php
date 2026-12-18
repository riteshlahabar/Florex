<?php

declare(strict_types=1);

namespace Florex\Delivery\Repositories\Admin;

use App\Support\Admin\SimpleTableSource;
use Florex\Delivery\Models\ServicePincode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Every PIN code, switched off or not - an admin has to see the inactive ones
 * to reactivate them, so this is deliberately not the cached active() list.
 *
 * @extends SimpleTableSource<ServicePincode>
 */
class PincodeAdminRepository extends SimpleTableSource
{
    protected function model(): string
    {
        return ServicePincode::class;
    }

    protected function searchColumns(): array
    {
        return ['pincode', 'area_name'];
    }

    protected function defaultOrder(Builder $builder): void
    {
        $builder->orderByDesc('is_active')->orderBy('pincode');
    }

    public function findByPincode(string $pincode): ?ServicePincode
    {
        return ServicePincode::query()->where('pincode', $pincode)->first();
    }

    /**
     * Whether any order or saved customer address carries this PIN. Both
     * store the PIN as a plain 6-digit string, not a key to this table, so it
     * is matched by value. A PIN in use is never deleted or renamed - it is
     * switched off instead.
     */
    public function isInUse(string $pincode): bool
    {
        return DB::table('orders')->where('pincode', $pincode)->exists()
            || DB::table('addresses')->where('pincode', $pincode)->exists();
    }

    public function delete(ServicePincode $pincode): void
    {
        $pincode->delete();
    }
}
