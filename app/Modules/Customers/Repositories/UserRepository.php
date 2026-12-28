<?php

declare(strict_types=1);

namespace Florex\Customers\Repositories;

use Florex\Customers\Enums\CustomerType;
use Florex\Customers\Models\User;
use Illuminate\Support\Carbon;

class UserRepository
{
    /**
     * The customer behind a mobile number. Callers pass a normalised one - see
     * Florex\Customers\Support\MobileNumber - because the column is the
     * account's identity and a "+91" must not miss the row.
     */
    public function findByPhone(string $phone): ?User
    {
        return User::query()->where('phone', $phone)->first();
    }

    public function typeOf(int $userId): ?CustomerType
    {
        return User::query()->find($userId, ['id', 'customer_type'])?->customer_type;
    }

    public function emailExists(string $email): bool
    {
        return User::query()->where('email', $email)->exists();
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

    /**
     * The profile photo path, or null to clear it. Written with forceFill
     * because `avatar` is deliberately not mass assignable: only the avatar
     * Actions, with a path ImageStore produced, may set it.
     */
    public function setAvatar(User $user, ?string $path): void
    {
        $user->forceFill(['avatar' => $path])->save();
    }

    public function touchLastLogin(User $user): void
    {
        $user->update(['last_login_at' => Carbon::now()]);
    }
}
