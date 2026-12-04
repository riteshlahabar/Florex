<?php

declare(strict_types=1);

namespace Florex\Customers\Exceptions;

use App\Support\Exceptions\DomainRuleException;

/**
 * An admin has disabled this customer, so a verified phone number is not enough
 * to let them back in.
 */
class CustomerDisabledException extends DomainRuleException
{
    public static function make(): self
    {
        return new self('This account has been disabled. Please contact FLOREX for help.');
    }

    public function errorCode(): string
    {
        return 'CUSTOMER_DISABLED';
    }
}
