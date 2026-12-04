<?php

declare(strict_types=1);

namespace Florex\Notifications\Repositories;

use Florex\Customers\Models\DeviceToken;

/**
 * Read-only access to the handsets a customer has registered.
 *
 * `device_tokens` belongs to the Customers module, which owns registration and
 * deregistration. This is the send side and reads only - it lives here rather
 * than as another method on Customers' repository so Phase 5 adds nothing to a
 * closed module, the same arrangement as reading Content's templates.
 */
class PushTokenRepository
{
    /**
     * @return array<int, string>
     */
    public function forUser(int $userId): array
    {
        return DeviceToken::query()
            ->where('user_id', $userId)
            ->orderByDesc('id')
            ->pluck('token')
            ->all();
    }

    /**
     * A token FCM rejected as unregistered. Keeping it would mean every later
     * send to that customer reports a failure that is not one.
     */
    public function forget(string $token): void
    {
        DeviceToken::query()->where('token', $token)->delete();
    }
}
