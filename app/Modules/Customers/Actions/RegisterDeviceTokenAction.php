<?php

declare(strict_types=1);

namespace Florex\Customers\Actions;

use Florex\Customers\Enums\DevicePlatform;
use Florex\Customers\Models\DeviceToken;
use Florex\Customers\Repositories\DeviceTokenRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Registers this phone's push token for the signed-in customer.
 *
 * A token already registered to ANOTHER customer is not silently moved. An
 * FCM token belongs to one app install, and the common honest case is a
 * phone that changed hands (or a sign-out whose deregister call never
 * arrived): the new owner must get their own order updates there, and the
 * previous owner must stop receiving theirs on a phone they no longer hold.
 * Refusing would break that phone for good.
 *
 * So the old registration is deleted and a fresh row inserted for this
 * customer - nothing (id, created_at, last_seen_at) carries over from the old
 * owner - and a warning is logged with both customer ids and a token
 * fingerprint, so a pattern of takeovers can be spotted. Someone replaying a
 * stolen token gains nothing private: pushes are delivered to the device that
 * holds the token, not to the caller.
 */
class RegisterDeviceTokenAction
{
    public function __construct(private readonly DeviceTokenRepository $devices) {}

    public function handle(
        int $userId,
        string $token,
        DevicePlatform $platform,
        ?string $appVersion = null,
    ): DeviceToken {
        return DB::transaction(function () use ($userId, $token, $platform, $appVersion): DeviceToken {
            $existing = $this->devices->findByToken($token);

            if ($existing !== null && (int) $existing->user_id !== $userId) {
                Log::warning('A push token registered to one customer was registered by another; the old registration was removed.', [
                    'previous_user_id' => $existing->user_id,
                    'new_user_id' => $userId,
                    'token_fingerprint' => substr(hash('sha256', $token), 0, 12),
                ]);

                $this->devices->delete($existing);
            }

            return $this->devices->upsertByToken($token, [
                'user_id' => $userId,
                'platform' => $platform,
                'app_version' => $appVersion,
                'last_seen_at' => now(),
            ]);
        });
    }
}
