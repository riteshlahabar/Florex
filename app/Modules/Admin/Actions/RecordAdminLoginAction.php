<?php

declare(strict_types=1);

namespace Florex\Admin\Actions;

use Florex\Admin\Models\AdminUser;
use Florex\Admin\Repositories\AdminUserRepository;

/**
 * Stamps an admin's last sign-in time once the sign-in has succeeded.
 */
class RecordAdminLoginAction
{
    public function __construct(private readonly AdminUserRepository $admins) {}

    public function handle(AdminUser $admin): void
    {
        $this->admins->recordLogin($admin);
    }
}
