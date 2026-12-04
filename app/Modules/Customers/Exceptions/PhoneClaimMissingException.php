<?php

declare(strict_types=1);

namespace Florex\Customers\Exceptions;

use App\Support\Api\ErrorCode;
use App\Support\Exceptions\DomainRuleException;

/**
 * The token verified, but carried no phone_number claim - so it cannot identify
 * a FLOREX customer.
 *
 * This happens when a token was minted by a non-phone Firebase provider
 * (Google, email link). Phone is the identity here, so such a token is refused
 * rather than used to create a phoneless account.
 */
class PhoneClaimMissingException extends DomainRuleException
{
    public static function make(): self
    {
        return new self('That sign-in carried no phone number. Please sign in with your mobile number.');
    }

    public function errorCode(): string
    {
        return ErrorCode::PHONE_CLAIM_MISSING;
    }

    public function field(): ?string
    {
        return 'id_token';
    }
}
