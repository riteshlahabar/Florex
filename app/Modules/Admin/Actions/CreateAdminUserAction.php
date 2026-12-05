<?php

declare(strict_types=1);

namespace Florex\Admin\Actions;

use Florex\Admin\Enums\AdminRole;
use Florex\Admin\Models\AdminUser;

/**
 * Creates a staff account. `role` is not mass assignable, so it is set
 * explicitly here - the one place an account is granted its access.
 */
final class CreateAdminUserAction
{
    public function handle(string $name, string $email, string $password, AdminRole $role): AdminUser
    {
        $admin = new AdminUser([
            'name' => $name,
            'email' => mb_strtolower(trim($email)),
            'password' => $password,
        ]);
        $admin->role = $role;
        $admin->is_active = true;
        $admin->save();

        return $admin;
    }
}
