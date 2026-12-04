<?php

declare(strict_types=1);

namespace Florex\Customers\Actions;

use Florex\Customers\Repositories\DeviceTokenRepository;

/**
 * Drops one device so no further push reaches it - called on sign-out and when
 * the app asks to be deregistered.
 *
 * The token arrives from the client, so the delete is scoped to the caller in
 * the repository. False means the token was not this customer's, which is
 * deliberately indistinguishable from "no such token": a customer must not be
 * able to probe for other people's device tokens.
 */
class DeregisterDeviceTokenAction
{
    public function __construct(private readonly DeviceTokenRepository $devices) {}

    public function handle(int $userId, string $token): bool
    {
        return $this->devices->deleteForUser($token, $userId) > 0;
    }
}
