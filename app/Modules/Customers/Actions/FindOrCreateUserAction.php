<?php

declare(strict_types=1);

namespace Florex\Customers\Actions;

use Florex\Customers\Exceptions\CustomerDisabledException;
use Florex\Customers\Models\User;
use Florex\Customers\Repositories\UserRepository;
use Illuminate\Support\Facades\DB;

/**
 * Called after the Firebase ID token has been verified, with the claims from
 * that verified token only.
 *
 * The phone number must come from the verified claims and never from a
 * client-supplied field - otherwise anyone could sign in as anyone.
 */
class FindOrCreateUserAction
{
    public function __construct(private readonly UserRepository $users) {}

    /**
     * @throws CustomerDisabledException
     */
    public function handle(string $firebaseUid, string $phone, ?string $name = null): User
    {
        return DB::transaction(function () use ($firebaseUid, $phone, $name): User {
            $user = $this->users->findByFirebaseUid($firebaseUid)
                ?? $this->users->findByPhone($phone);

            if ($user === null) {
                return $this->users->create([
                    'phone' => $phone,
                    'firebase_uid' => $firebaseUid,
                    'name' => $name ?? '',
                    'last_login_at' => now(),
                ]);
            }

            if (! $user->is_active) {
                throw CustomerDisabledException::make();
            }

            $this->users->update($user, [
                'firebase_uid' => $firebaseUid,
                'last_login_at' => now(),
            ]);

            return $user->refresh();
        });
    }
}
