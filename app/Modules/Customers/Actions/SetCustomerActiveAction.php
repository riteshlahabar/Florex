<?php

declare(strict_types=1);

namespace Florex\Customers\Actions;

use Florex\Customers\Models\User;
use Florex\Customers\Repositories\Admin\CustomerAdminRepository;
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
        private readonly CustomerAdminRepository $customers,
        private readonly EndCustomerSessionsAction $endSessions,
    ) {}

    public function handle(User $user, bool $active): void
    {
        DB::transaction(function () use ($user, $active): void {
            $this->customers->setActive($user, $active);

            if (! $active) {
                $this->endSessions->handle($user);
            }
        });
    }
}
