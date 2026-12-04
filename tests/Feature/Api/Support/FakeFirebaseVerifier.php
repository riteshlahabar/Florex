<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Support;

use Florex\Customers\Contracts\VerifiesFirebaseTokens;
use Florex\Customers\Services\VerifiedFirebaseUser;
use Throwable;

/**
 * Stands in for Google's key verification.
 *
 * The Firebase service-account JSON is still with the client, and the Flutter
 * team cannot wait on it - so the auth path is tested against the contract
 * rather than a live project. What this fake must never do is accept a phone
 * number from the request: it returns claims, exactly as the real verifier does.
 */
final class FakeFirebaseVerifier implements VerifiesFirebaseTokens
{
    private ?Throwable $failure = null;

    public function __construct(
        private string $uid = 'firebase-uid-1',
        private string $phone = '+919812345678',
    ) {}

    public function returns(string $uid, string $phone): self
    {
        $this->uid = $uid;
        $this->phone = $phone;
        $this->failure = null;

        return $this;
    }

    public function failsWith(Throwable $failure): self
    {
        $this->failure = $failure;

        return $this;
    }

    public function verify(string $idToken): VerifiedFirebaseUser
    {
        if ($this->failure !== null) {
            throw $this->failure;
        }

        return new VerifiedFirebaseUser(uid: $this->uid, phone: $this->phone);
    }
}
