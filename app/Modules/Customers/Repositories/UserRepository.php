<?php

declare(strict_types=1);

namespace Florex\Customers\Repositories;

use Florex\Customers\Models\User;
use Illuminate\Support\Carbon;

class UserRepository
{
    public function findByFirebaseUid(string $firebaseUid): ?User
    {
        return User::query()->where('firebase_uid', $firebaseUid)->first();
    }

    public function findByPhone(string $phone): ?User
    {
        return User::query()->where('phone', $phone)->first();
    }

    /**
     * Refreshed before it is returned so database defaults - is_active in
     * particular, which is not mass assignable - are hydrated. Without this a
     * brand-new customer serialises with is_active null while a returning one
     * serialises true.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): User
    {
        $user = User::query()->create($attributes);

        return $user->refresh();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(User $user, array $attributes): void
    {
        $user->update($attributes);
    }

    public function touchLastLogin(User $user): void
    {
        $user->update(['last_login_at' => Carbon::now()]);
    }
}
