<?php

declare(strict_types=1);

namespace Florex\Customers\Contracts;

use Florex\Customers\Exceptions\FirebaseTokenInvalidException;
use Florex\Customers\Exceptions\PhoneClaimMissingException;
use Florex\Customers\Services\VerifiedFirebaseUser;

/**
 * Verifies a Firebase ID token and returns the claims worth trusting.
 *
 * An interface rather than the SDK class directly, so tests exchange a token
 * without a live Firebase project - the credentials are still with the client
 * and the Flutter team must not wait on them.
 */
interface VerifiesFirebaseTokens
{
    /**
     * @throws FirebaseTokenInvalidException when signature, audience, issuer or expiry fails
     * @throws PhoneClaimMissingException when the verified token carries no phone number
     */
    public function verify(string $idToken): VerifiedFirebaseUser;
}
