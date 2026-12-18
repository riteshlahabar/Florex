<?php

declare(strict_types=1);

namespace Florex\Customers\Repositories;

use Florex\Customers\Models\User;
use Illuminate\Support\Carbon;

class UserRepository
{
    /**
     * The customer behind an address. Callers pass a normalised address -
     * see Florex\Customers\Support\EmailAddress - because the column is the
     * account's identity and a capital letter must not miss the row.
     */
    public function findByEmail(string $email): ?User
    {
        return User::query()->where('email', $email)->first();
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
