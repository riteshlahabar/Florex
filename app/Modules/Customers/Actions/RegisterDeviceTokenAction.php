<?php

declare(strict_types=1);

namespace Florex\Customers\Actions;

use Florex\Customers\Enums\DevicePlatform;
use Florex\Customers\Models\DeviceToken;
use Florex\Customers\Repositories\DeviceTokenRepository;

/**
 * Upserts on the token, reassigning it to this customer if the device changed
 * hands - otherwise the previous owner would keep receiving their order updates.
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
        return $this->devices->upsertByToken($token, [
            'user_id' => $userId,
            'platform' => $platform,
            'app_version' => $appVersion,
            'last_seen_at' => now(),
        ]);
    }
}
