<?php

declare(strict_types=1);

namespace Florex\Customers\Exceptions;

use App\Support\Api\ErrorCode;
use App\Support\Exceptions\DomainRuleException;

/**
 * The code does not match, or there is no live code for that address.
 *
 * One exception for both, and one message: telling a caller "no code was ever
 * sent to that address" would turn the sign-in form into a way to ask FLOREX
 * which email addresses have accounts.
 */
class OtpInvalidException extends DomainRuleException
{
    public static function make(): self
    {
        return new self('That code is not right. Please check the email and try again.');
    }

    public function errorCode(): string
    {
        return ErrorCode::OTP_INVALID;
    }

    public function field(): ?string
    {
        return 'code';
    }
}
