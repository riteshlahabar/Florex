<?php

declare(strict_types=1);

namespace Florex\Admin\Actions;

use Florex\Admin\Enums\AdminRole;
use Florex\Admin\Models\AdminUser;
use Florex\Admin\Repositories\AdminUserRepository;
use Illuminate\Support\Facades\DB;

/**
 * Creates a staff account, active, with its password hashed. It asks no
 * permission: the server's `florex:admin:create` command calls it directly, the
 * admin panel only through AddAdminUserAction.
 */
final class CreateAdminUserAction
{
    public function __construct(
        private readonly AdminUserRepository $admins,
        private readonly RecordAdminUserChangeAction $record,
    ) {}

    public function handle(string $name, string $email, string $password, AdminRole $role): AdminUser
    {
        $admin = new AdminUser([
            'name' => $name,
            'email' => mb_strtolower(trim($email)),
            'password' => $password,
        ]);

        DB::transaction(function () use ($admin, $role): void {
            $this->admins->save($admin, $role, active: true);
            $this->record->handle(before: null, after: $admin);
        });

        return $admin;
    }
}
