<?php

declare(strict_types=1);

namespace Florex\Customers\Exceptions;

use App\Support\Api\ErrorCode;
use App\Support\Exceptions\DomainRuleException;

/**
 * Too many wrong guesses against one code, so that code is finished.
 *
 * The cap is what makes a six-digit code safe: without it, a script walks the
 * million possibilities while the code is still live.
 */
class OtpAttemptsExceededException extends DomainRuleException
{
    public static function make(): self
    {
        return new self('Too many incorrect attempts. Please ask for a new code.');
    }

    public function errorCode(): string
    {
        return ErrorCode::OTP_ATTEMPTS_EXCEEDED;
    }

    public function field(): ?string
    {
        return 'code';
    }
}
