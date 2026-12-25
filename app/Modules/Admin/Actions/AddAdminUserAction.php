<?php

declare(strict_types=1);

namespace Florex\Admin\Actions;

use Florex\Admin\Enums\AdminRole;
use Florex\Admin\Models\AdminUser;
use Florex\Admin\Support\AdminUserRules;
use Illuminate\Support\Facades\DB;

/**
 * An admin adds another. The role may not do more than their own.
 */
final class AddAdminUserAction
{
    public function __construct(
        private readonly AdminUserRules $rules,
        private readonly CreateAdminUserAction $create,
    ) {}

    public function handle(AdminUser $actor, string $name, string $email, string $password, AdminRole $role): AdminUser
    {
        return DB::transaction(function () use ($actor, $name, $email, $password, $role): AdminUser {
            $this->rules->mayGive($this->rules->actor($actor), $role);

            return $this->create->handle($name, $email, $password, $role);
        });
    }
}
