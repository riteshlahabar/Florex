<?php

declare(strict_types=1);

namespace Florex\Customers\Actions;

use Florex\Admin\Actions\RecordAuditAction;
use Florex\Customers\Exceptions\AccountDeletedException;
use Florex\Customers\Models\User;
use Florex\Customers\Repositories\Admin\CustomerAdminRepository;
use Florex\Customers\Repositories\UserRepository;
use Florex\Customers\Support\CustomerAudit;
use Illuminate\Support\Facades\DB;

/**
 * Disable or re-enable a customer account.
 *
 * Disabling signs the customer out everywhere, at once.
 * LogOutDisabledCustomer catches any session this could not reach, and
 * FindOrCreateUserAction refuses a disabled customer at the next sign-in.
 */
final class SetCustomerActiveAction
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly CustomerAdminRepository $customers,
        private readonly EndCustomerSessionsAction $endSessions,
        private readonly RecordAuditAction $record,
    ) {}

    /**
     * @throws AccountDeletedException
     */
    public function handle(User $user, bool $active): void
    {
        DB::transaction(function () use ($user, $active): void {
            $locked = $this->users->lockForUpdate($user->id);

            if ($locked->isDeleted()) {
                throw AccountDeletedException::make();
            }

            $this->customers->setActive($user, $active);
            $this->record->handle([CustomerAudit::account($user, $locked->is_active, $active)]);

            if (! $active) {
                $this->endSessions->handle($user);
            }
        });
    }
}
