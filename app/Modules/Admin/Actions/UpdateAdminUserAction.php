<?php

declare(strict_types=1);

namespace Florex\Admin\Actions;

use Florex\Admin\Enums\AdminRole;
use Florex\Admin\Models\AdminUser;
use Florex\Admin\Repositories\AdminUserRepository;
use Florex\Admin\Support\AdminUserRules;
use Illuminate\Support\Facades\DB;

/**
 * Edits an admin's name, email, password and role. Nobody changes their own
 * role, and the last active super admin keeps theirs.
 *
 * A new role counts from the person's next click: it is read from the database
 * on every request. A new password ends their other sign-ins
 * (EnsureAdminSessionIsCurrent).
 */
final class UpdateAdminUserAction
{
    public function __construct(
        private readonly AdminUserRules $rules,
        private readonly AdminUserRepository $admins,
        private readonly RecordAdminUserChangeAction $record,
    ) {}

    /**
     * @param  AdminRole|null  $role  null leaves it as it is
     * @param  string|null  $password  null leaves it as it is
     */
    public function handle(AdminUser $actor, AdminUser $person, string $name, string $email, ?AdminRole $role, ?string $password): AdminUser
    {
        return DB::transaction(function () use ($actor, $person, $name, $email, $role, $password): AdminUser {
            $change = $this->rules->change($actor, $person);
            $person = $change->person;
            $before = clone $person;
            $role ??= $person->role;

            if ($role !== $person->role) {
                match (true) {
                    $change->isSelf() => AdminUserRules::refuse('role', 'You cannot change your own role.'),
                    $change->isLastSuperAdmin() => AdminUserRules::refuse('role', 'This is the last active super admin. Make another one first.'),
                    default => $this->rules->mayGive($change->actor, $role),
                };
            }

            $person->fill(['name' => $name, 'email' => mb_strtolower(trim($email))]);

            if ($password !== null) {
                $person->password = $password;
            }

            $this->admins->save($person, $role, $person->is_active);
            $this->record->handle($before, $person, $change->actor->id);

            return $person;
        }, attempts: 3); // two admins changing each other at once
    }
}
