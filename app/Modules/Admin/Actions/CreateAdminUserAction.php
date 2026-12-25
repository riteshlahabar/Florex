<?php

declare(strict_types=1);

namespace Florex\Admin\Actions;

use Florex\Admin\Enums\AdminRole;
use Florex\Admin\Models\AdminUser;
use Florex\Admin\Repositories\AdminUserRepository;

/**
 * Creates a staff account, active, with its password hashed. It asks no
 * permission: the server's `florex:admin:create` command calls it directly, the
 * admin panel only through AddAdminUserAction.
 */
final class CreateAdminUserAction
{
    public function __construct(private readonly AdminUserRepository $admins) {}

    public function handle(string $name, string $email, string $password, AdminRole $role): AdminUser
    {
        $admin = new AdminUser([
            'name' => $name,
            'email' => mb_strtolower(trim($email)),
            'password' => $password,
        ]);

        $this->admins->save($admin, $role, active: true);

        return $admin;
    }
}
