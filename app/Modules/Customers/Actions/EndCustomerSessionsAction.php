<?php

declare(strict_types=1);

namespace Florex\Customers\Actions;

use Florex\Customers\Models\User;
use Florex\Customers\Repositories\Admin\CustomerAdminRepository;
use Florex\Customers\Repositories\SessionRepository;

/**
 * Signs a customer out everywhere, at once:
 * - every Sanctum token is revoked, so the app is logged out at its next call;
 * - every website session row is deleted, so a signed-in browser is too;
 * - the remember token is rotated, so a "remember me" cookie cannot sign
 *   them straight back in.
 */
final class EndCustomerSessionsAction
{
    public function __construct(
        private readonly CustomerAdminRepository $customers,
        private readonly SessionRepository $sessions,
    ) {}

    public function handle(User $user): void
    {
        $this->customers->revokeTokens($user);
        $this->customers->rotateRememberToken($user);
        $this->sessions->deleteForUser($user->id);
    }
}
