<?php

declare(strict_types=1);

namespace Florex\Customers\Exceptions;

use App\Support\Api\ErrorCode;
use App\Support\Exceptions\DomainRuleException;

/**
 * Staff tried to enable or approve an account its owner deleted.
 */
class AccountDeletedException extends DomainRuleException
{
    public static function make(): self
    {
        return new self('This customer deleted their account, so it cannot be changed.');
    }

    public function errorCode(): string
    {
        return ErrorCode::ILLEGAL_STATUS_TRANSITION;
    }

    public function field(): string
    {
        return 'approval_status';
    }
}
