<?php

declare(strict_types=1);

namespace Florex\Customers\Exceptions;

use App\Support\Api\ErrorCode;
use App\Support\Exceptions\DomainRuleException;

/**
 * The Firebase ID token did not verify: bad signature, wrong project, expired,
 * revoked or simply not a JWT.
 *
 * The message stays deliberately vague. Telling a caller which check failed
 * would help someone shape a forged token, and the customer cannot act on the
 * difference anyway - they just sign in again.
 */
class FirebaseTokenInvalidException extends DomainRuleException
{
    public static function make(): self
    {
        return new self('That sign-in could not be verified. Please request a new code.');
    }

    public static function expired(): self
    {
        return new self('That sign-in has expired. Please request a new code.');
    }

    public static function wrongProject(): self
    {
        return new self('That sign-in could not be verified. Please request a new code.');
    }

    public function errorCode(): string
    {
        return ErrorCode::FIREBASE_TOKEN_INVALID;
    }

    public function field(): ?string
    {
        return 'id_token';
    }
}
