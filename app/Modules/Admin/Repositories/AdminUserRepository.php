<?php

declare(strict_types=1);

namespace Florex\Admin\Repositories;

use Florex\Admin\Models\AdminUser;

class AdminUserRepository
{
    public function recordLogin(AdminUser $admin): void
    {
        $admin->forceFill(['last_login_at' => now()])->save();
    }
}
