<?php

declare(strict_types=1);

namespace Florex\Customers\Actions;

use Florex\Customers\Models\User;
use Florex\Customers\Repositories\Admin\CustomerAdminRepository;
use Florex\Customers\Repositories\SessionRepository;
use Illuminate\Support\Facades\DB;

/**
 * Disable or re-enable a customer account.
 *
 * Disabling signs the customer out everywhere, at once:
 * - every Sanctum token is revoked, so the app is logged out at its next call;
 * - every website session row is deleted, so a signed-in browser is too;
 * - the remember token is rotated, so a "remember me" cookie cannot sign
 *   them straight back in.
 * LogOutDisabledCustomer catches any session this could not reach, and
 * FindOrCreateUserAction refuses a disabled customer at the next sign-in.
 */
final class SetCustomerActiveAction
{
    public function __construct(
        private readonly CustomerAdminRepository $customers,
        private readonly SessionRepository $sessions,
    ) {}

    public function handle(User $user, bool $active): void
    {
        DB::transaction(function () use ($user, $active): void {
            $this->customers->setActive($user, $active);

            if (! $active) {
                $this->customers->revokeTokens($user);
                $this->customers->rotateRememberToken($user);
                $this->sessions->deleteForUser($user->id);
            }
        });
    }
}
