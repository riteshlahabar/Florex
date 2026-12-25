<?php

declare(strict_types=1);

namespace Florex\Admin\Repositories;

use Florex\Admin\Enums\AdminRole;
use Florex\Admin\Models\AdminUser;
use Illuminate\Database\Eloquent\Collection;

/**
 * The only writer of `role` and `is_active`, which are not mass assignable.
 */
class AdminUserRepository
{
    public function recordLogin(AdminUser $admin): void
    {
        $admin->forceFill(['last_login_at' => now()])->save();
    }

    /**
     * Locks these people and every super admin, in id order. Call inside a
     * transaction.
     *
     * @param  array<int, int>  $ids
     * @return Collection<int, AdminUser> keyed by id
     */
    public function lockForChange(array $ids): Collection
    {
        return AdminUser::query()
            ->where(fn ($people) => $people
                ->whereKey($ids)
                ->orWhere('role', AdminRole::SuperAdmin))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
    }

    /**
     * Saves the account with what may not be mass assigned.
     */
    public function save(AdminUser $person, AdminRole $role, bool $active): void
    {
        $person->forceFill(['role' => $role, 'is_active' => $active])->save();
    }

    public function delete(AdminUser $person): void
    {
        $person->delete();
    }
}
