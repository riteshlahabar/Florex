<?php

declare(strict_types=1);

namespace Florex\Customers\Exceptions;

use App\Support\Api\ErrorCode;
use App\Support\Exceptions\DomainRuleException;

/**
 * The email given at sign-up belongs to another customer. Thrown only after the
 * code is checked, and the code is not used up: the customer corrects the
 * address and sends the same code again.
 */
class EmailInUseException extends DomainRuleException
{
    public static function make(): self
    {
        return new self('That email address is already on another FLOREX account. Use a different one, or contact FLOREX.');
    }

    public function errorCode(): string
    {
        return ErrorCode::EMAIL_IN_USE;
    }

    public function field(): string
    {
        return 'email';
    }
}
