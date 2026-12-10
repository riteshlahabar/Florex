<?php

declare(strict_types=1);

namespace Florex\Customers\Exceptions;

use App\Support\Api\ErrorCode;
use App\Support\Exceptions\DomainRuleException;

/**
 * Login was chosen, the code was right, and no customer uses that address.
 *
 * Only ever thrown after the code has been checked, so it tells nothing to
 * someone who does not own the mailbox. The code is not used up: the client
 * asks for a name and signs up with the same code.
 */
class AccountNotFoundException extends DomainRuleException
{
    public static function make(): self
    {
        return new self('There is no FLOREX account for this email yet. Enter your name to create one.');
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
