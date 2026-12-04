<?php

declare(strict_types=1);

namespace Florex\Customers\Services;

/**
 * The only two values the auth path is allowed to trust, both read from the
 * VERIFIED claims of a Firebase ID token.
 *
 * Nothing in this object comes from the request body. That is the point: if the
 * backend accepted a client-supplied phone field, anyone could post somebody
 * else's number and receive a valid session (docs/03-api/authentication.md).
 */
final readonly class VerifiedFirebaseUser
{
    public function __construct(
        public string $uid,
        public string $phone,
    ) {}
}
