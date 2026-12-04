<?php

declare(strict_types=1);

namespace Florex\Customers\Services;

use Florex\Customers\Contracts\VerifiesFirebaseTokens;
use Florex\Customers\Exceptions\FirebaseTokenInvalidException;
use Florex\Customers\Exceptions\PhoneClaimMissingException;
use Kreait\Firebase\Contract\Auth;
use Kreait\Firebase\Exception\Auth\FailedToVerifyToken;
use Kreait\Firebase\Exception\Auth\RevokedIdToken;
use Lcobucci\JWT\UnencryptedToken;
use Throwable;

/**
 * Verifies a Firebase ID token against Google's public keys.
 *
 * The SDK checks the signature, the issuer and the expiry, and - because the
 * client is built from the service account - the audience too. The audience is
 * then asserted a second time against the configured project id, because that
 * check is the one standing between FLOREX and a valid token minted in somebody
 * else's Firebase project.
 *
 * `checkIfRevoked` is on: a customer who signs out everywhere, or an account an
 * admin disables in Firebase, must not keep exchanging an old token.
 */
final readonly class KreaitFirebaseVerifier implements VerifiesFirebaseTokens
{
    /**
     * A small leeway absorbs clock skew between Google's signing servers and
     * this one. Any larger and an expired token would stay usable.
     */
    private const int LEEWAY_SECONDS = 60;

    public function __construct(
        private Auth $auth,
        private ?string $projectId,
    ) {}

    public function verify(string $idToken): VerifiedFirebaseUser
    {
        $token = $this->verifyToken($idToken);

        $this->assertAudience($token);

        return new VerifiedFirebaseUser(
            uid: $this->uid($token),
            phone: $this->phone($token),
        );
    }

    private function verifyToken(string $idToken): UnencryptedToken
    {
        try {
            return $this->auth->verifyIdToken($idToken, checkIfRevoked: true, leewayInSeconds: self::LEEWAY_SECONDS);
        } catch (RevokedIdToken) {
            throw FirebaseTokenInvalidException::expired();
        } catch (FailedToVerifyToken) {
            throw FirebaseTokenInvalidException::make();
        } catch (Throwable) {
            // A malformed string never reaches the signature check - the SDK
            // rejects it as an argument. Same answer to the caller either way.
            throw FirebaseTokenInvalidException::make();
        }
    }

    /**
     * Defence in depth. The SDK already matches `aud` to the service account's
     * project, but this makes the requirement explicit and survives a future
     * change of Firebase client.
     */
    private function assertAudience(UnencryptedToken $token): void
    {
        if ($this->projectId === null || $this->projectId === '') {
            return;
        }

        /** @var list<string>|string $audience */
        $audience = $token->claims()->get('aud', []);

        $audiences = is_array($audience) ? $audience : [$audience];

        if (! in_array($this->projectId, $audiences, true)) {
            throw FirebaseTokenInvalidException::wrongProject();
        }
    }

    private function uid(UnencryptedToken $token): string
    {
        $uid = $token->claims()->get('sub');

        if (! is_string($uid) || $uid === '') {
            throw FirebaseTokenInvalidException::make();
        }

        return $uid;
    }

    /**
     * The phone number, taken only from the verified claims. This is the single
     * most important line in the auth path.
     */
    private function phone(UnencryptedToken $token): string
    {
        $phone = $token->claims()->get('phone_number');

        if (! is_string($phone) || $phone === '') {
            throw PhoneClaimMissingException::make();
        }

        return $phone;
    }
}
