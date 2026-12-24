<?php

declare(strict_types=1);

namespace Florex\Customers\Exceptions;

use App\Support\Api\ErrorCode;
use App\Support\Exceptions\DomainRuleException;

/**
 * Login was chosen, the code was right, and no customer uses that number.
 *
 * Only ever thrown after the code has been checked, so it tells nothing to
 * someone who does not own the number. The code is not used up: the client
 * asks for the sign-up details and signs up with the same code.
 */
class AccountNotFoundException extends DomainRuleException
{
    public static function make(): self
    {
        return new self('There is no FLOREX account for this number yet. Fill in your details to create one.');
    }

    public function errorCode(): string
    {
        return ErrorCode::ACCOUNT_NOT_FOUND;
    }

    public function field(): string
    {
        return 'name';
    }
}
