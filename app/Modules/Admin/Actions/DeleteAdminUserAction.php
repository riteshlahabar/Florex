<?php

declare(strict_types=1);

namespace Florex\Admin\Actions;

use Florex\Admin\Models\AdminUser;
use Florex\Admin\Repositories\AdminUserRepository;
use Florex\Admin\Repositories\AdminUserTableRepository;
use Florex\Admin\Support\AdminUserRules;
use Illuminate\Support\Facades\DB;

/**
 * Permanently deletes an admin - only when no record names them. Otherwise they
 * are switched off instead, which keeps who did what.
 */
final class DeleteAdminUserAction
{
    public const string FIELD = 'delete';

    public const string IN_USE = 'This person is named on orders or other records - switch them off instead.';

    public function __construct(
        private readonly AdminUserRules $rules,
        private readonly AdminUserRepository $admins,
        private readonly AdminUserTableRepository $records,
        private readonly RecordAdminUserChangeAction $record,
    ) {}

    public function handle(AdminUser $actor, AdminUser $person): void
    {
        DB::transaction(function () use ($actor, $person): void {
            $change = $this->rules->change($actor, $person);

            match (true) {
                $change->isSelf() => AdminUserRules::refuse(self::FIELD, 'You cannot delete your own account.'),
                $change->isLastSuperAdmin() => AdminUserRules::refuse(self::FIELD, 'This is the last active super admin. Make another one first.'),
                $this->records->isInUse($change->person) => AdminUserRules::refuse(self::FIELD, self::IN_USE),
                default => $this->admins->delete($change->person),
            };

            $this->record->handle($change->person, null, $change->actor->id);
        }, attempts: 3); // two admins changing each other at once
    }
}
