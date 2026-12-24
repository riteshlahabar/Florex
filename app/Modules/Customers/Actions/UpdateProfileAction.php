<?php

declare(strict_types=1);

namespace Florex\Customers\Actions;

use Florex\Customers\Models\User;
use Florex\Customers\Repositories\UserRepository;

/**
 * Name and email address only.
 *
 * The mobile number is the identity (decision D20). Changing it would mean
 * proving ownership of the new number with a code sent to it, so it is
 * deliberately not editable here.
 */
class UpdateProfileAction
{
    public function __construct(private readonly UserRepository $users) {}

    public function handle(User $user, string $name, string $email): User
    {
        $this->users->update($user, ['name' => $name, 'email' => mb_strtolower(trim($email))]);

        return $user->refresh();
    }
}
