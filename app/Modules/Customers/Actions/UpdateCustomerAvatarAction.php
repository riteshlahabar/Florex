<?php

declare(strict_types=1);

namespace Florex\Customers\Actions;

use App\Support\Images\ImageStore;
use Florex\Customers\Models\User;
use Florex\Customers\Repositories\UserRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Sets or replaces the customer's profile photo.
 *
 * The file gets a random name under uploads/avatars, so a customer can never
 * choose a path or overwrite another file. Inside the transaction a failed
 * save deletes the new file again, and the old one goes only after the commit
 * and only if nothing else still points at it.
 */
class UpdateCustomerAvatarAction
{
    public const FOLDER = 'avatars';

    public function __construct(
        private readonly UserRepository $users,
        private readonly ImageStore $images,
    ) {}

    public function handle(User $user, UploadedFile $photo): User
    {
        $previous = $user->avatar;

        DB::transaction(function () use ($user, $photo, $previous): void {
            $this->users->setAvatar($user, $this->images->store($photo, self::FOLDER));
            $this->images->deleteIfUnused($previous);
        });

        return $user->refresh();
    }
}
