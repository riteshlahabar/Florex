<?php

declare(strict_types=1);

namespace Florex\Customers\Repositories;

use Florex\Customers\Models\DeviceToken;

class DeviceTokenRepository
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function upsertByToken(string $token, array $attributes): DeviceToken
    {
        $device = DeviceToken::query()->where('token', $token)->first();

        if ($device instanceof DeviceToken) {
            $device->update($attributes);

            return $device->refresh();
        }

        return DeviceToken::query()->create(['token' => $token, ...$attributes]);
    }

    public function findByToken(string $token): ?DeviceToken
    {
        return DeviceToken::query()->where('token', $token)->first();
    }

    /**
     * Removes one registration row outright, so a token taken over by a new
     * owner starts as a fresh row with nothing carried over from the old one.
     */
    public function delete(DeviceToken $device): void
    {
        DeviceToken::query()->whereKey($device->getKey())->delete();
    }

    /**
     * Deregister one device, scoped to its owner.
     *
     * The token arrives in the URL, so this is scoped on **both** columns: an
     * unscoped delete would let any authenticated customer deregister anyone
     * else's device by guessing or replaying a token. Returns the number of
     * rows removed, so a caller can tell "deleted" from "was never yours".
     */
    public function deleteForUser(string $token, int $userId): int
    {
        return DeviceToken::query()
            ->where('token', $token)
            ->where('user_id', $userId)
            ->delete();
    }

    /**
     * Deregister every device for a customer - an admin disabling an account,
     * so no further push reaches their phones.
     */
    public function deleteAllForUser(int $userId): int
    {
        return DeviceToken::query()->where('user_id', $userId)->delete();
    }
}
