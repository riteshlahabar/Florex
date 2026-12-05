<?php

declare(strict_types=1);

namespace Florex\Customers\Services;

use Florex\Customers\Contracts\VerifiesFirebaseTokens;
use Florex\Customers\Exceptions\FirebaseTokenInvalidException;

/**
 * A stand-in for Firebase so the sign-in flow can be walked through on a
 * developer machine before the client's Firebase project exists.
 *
 * It accepts `local-otp-dev-token:<10-digit number>:123456` and nothing else. This trusts
 * the number the browser sends, which is exactly what the real verifier must
 * never do - so it is bound only when BOTH the app environment is `local` and
 * FIREBASE_LOCAL_FAKE is true. Production ignores the flag entirely.
 */
final class LocalFakeFirebaseVerifier implements VerifiesFirebaseTokens
{
    public const CODE = '123456';

    public static function enabled(): bool
    {
        return app()->environment('local') && (bool) config('services.firebase.local_fake');
    }

    public function verify(string $idToken): VerifiedFirebaseUser
    {
        if (preg_match('/^local-otp-dev-token:([6-9]\d{9}):(\d{6})$/', $idToken, $match) !== 1 || $match[2] !== self::CODE) {
            throw FirebaseTokenInvalidException::make();
        }

        return new VerifiedFirebaseUser(uid: 'local-'.$match[1], phone: '+91'.$match[1]);
    }
}
