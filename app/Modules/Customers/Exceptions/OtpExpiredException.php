<?php

declare(strict_types=1);

namespace Florex\Customers\Exceptions;

use App\Support\Api\ErrorCode;
use App\Support\Exceptions\DomainRuleException;

/**
 * The code was right once but its window has closed.
 *
 * Kept separate from OTP_INVALID because the customer's next move is
 * different: there is nothing to re-read, they need a new code.
 */
class OtpExpiredException extends DomainRuleException
{
    public static function make(): self
    {
        return new self('That code has expired. Please ask for a new one.');
    }

    public function errorCode(): string
    {
        return ErrorCode::OTP_EXPIRED;
    }

    public function field(): ?string
    {
        return 'code';
    }
}
