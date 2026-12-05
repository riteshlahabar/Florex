<?php

declare(strict_types=1);

namespace Florex\Customers\Actions;

use Florex\Customers\Models\User;
use Florex\Customers\Repositories\Admin\CustomerAdminRepository;
use Illuminate\Support\Facades\DB;

/**
 * Disable or re-enable a customer account.
 *
 * Disabling also revokes every Sanctum token, so a signed-in app or browser
 * is logged out at its next request instead of carrying on until the token
 * expires. FindOrCreateUserAction already refuses a disabled customer at the
 * next sign-in.
 */
final class SetCustomerActiveAction
{
    public function __construct(private readonly CustomerAdminRepository $customers) {}

    public function handle(User $user, bool $active): void
    {
        DB::transaction(function () use ($user, $active): void {
            $this->customers->setActive($user, $active);

            if (! $active) {
                $this->customers->revokeTokens($user);
            }
        });
    }
}
