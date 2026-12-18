<?php

declare(strict_types=1);

namespace Florex\Customers\Actions;

use App\Support\Images\ImageStore;
use Florex\Customers\Models\User;
use Florex\Customers\Repositories\UserRepository;

/**
 * Clears the customer's profile photo and deletes its file when nothing else
 * uses it. Removing a photo that is not there is not an error.
 */
class RemoveCustomerAvatarAction
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly ImageStore $images,
    ) {}

    public function handle(User $user): User
    {
        $previous = $user->avatar;

        if ($previous !== null) {
            $this->users->setAvatar($user, null);
            $this->images->deleteIfUnused($previous);
        }

        return $user->refresh();
    }
}
