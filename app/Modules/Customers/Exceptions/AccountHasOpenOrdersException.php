<?php

declare(strict_types=1);

namespace Florex\Customers\Exceptions;

use App\Support\Api\ErrorCode;
use App\Support\Exceptions\DomainRuleException;

/**
 * An order is still on its way, or FLOREX still owes the customer money for one.
 */
class AccountHasOpenOrdersException extends DomainRuleException
{
    public static function make(): self
    {
        return new self('You have an order or a refund that is not finished yet. You can delete your account once it is.');
    }

    public function errorCode(): string
    {
        return ErrorCode::ACCOUNT_HAS_OPEN_ORDERS;
    }
}
