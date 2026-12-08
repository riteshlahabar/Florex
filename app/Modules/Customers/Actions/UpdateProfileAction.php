<?php

declare(strict_types=1);

namespace Florex\Customers\Actions;

use Florex\Customers\Models\User;
use Florex\Customers\Repositories\UserRepository;

/**
 * Name and optional contact number only.
 *
 * The email address is the identity (decision D4). Changing it would mean
 * proving ownership of the new address with a code sent to it, so it is
 * deliberately not editable here - a profile form that could move an account
 * to any address is an account takeover with extra steps.
 */
class UpdateProfileAction
{
    public function __construct(private readonly UserRepository $users) {}

    public function handle(User $user, string $name, ?string $phone = null): User
    {
        $this->users->update($user, ['name' => $name, 'phone' => $phone]);

        return $user->refresh();
    }
}
