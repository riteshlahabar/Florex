<?php

declare(strict_types=1);

namespace Florex\Admin\Actions;

use Florex\Admin\Models\AdminUser;
use Florex\Admin\Repositories\AdminUserRepository;
use Florex\Admin\Support\AdminUserRules;
use Illuminate\Support\Facades\DB;

/**
 * Switches an admin on or off. Off refuses their next sign-in and ends the ones
 * already open at their next click (EnsureAdminSessionIsCurrent).
 */
final class SetAdminUserActiveAction
{
    public const string FIELD = 'is_active';

    public function __construct(
        private readonly AdminUserRules $rules,
        private readonly AdminUserRepository $admins,
        private readonly RecordAdminUserChangeAction $record,
    ) {}

    public function handle(AdminUser $actor, AdminUser $person, bool $active): void
    {
        DB::transaction(function () use ($actor, $person, $active): void {
            $change = $this->rules->change($actor, $person);

            if ($change->isSelf()) {
                AdminUserRules::refuse(self::FIELD, 'You cannot switch your own account on or off.');
            }

            if (! $active && $change->isLastSuperAdmin()) {
                AdminUserRules::refuse(self::FIELD, 'This is the last active super admin. Make another one first.');
            }

            $before = clone $change->person;

            $this->admins->save($change->person, $change->person->role, $active);
            $this->record->handle($before, $change->person, $change->actor->id);
        }, attempts: 3); // two admins changing each other at once
    }
}
