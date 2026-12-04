<?php

declare(strict_types=1);

namespace Florex\Customers\Actions;

use Florex\Customers\Models\User;
use Florex\Customers\Repositories\UserRepository;

/**
 * Name and optional email only. Changing the phone number means changing the
 * identity, which requires re-verification through Firebase - so it is
 * deliberately not possible here.
 */
class UpdateProfileAction
{
    public function __construct(private readonly UserRepository $users) {}

    public function handle(User $user, string $name, ?string $email = null): User
    {
        $this->users->update($user, ['name' => $name, 'email' => $email]);

        return $user->refresh();
    }
}
