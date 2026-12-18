<?php

declare(strict_types=1);

namespace Florex\Orders\Exceptions;

use App\Support\Exceptions\DomainRuleException;

/**
 * The customer already has as many unsettled orders as the shop allows
 * (`orders.max_open_per_customer`). Each one holds stock and a slot place, so
 * an unlimited number would let one account empty the shop without paying.
 */
class TooManyOpenOrdersException extends DomainRuleException
{
    public static function make(int $limit): self
    {
        return new self(sprintf(
            'You already have %d %s waiting for payment or confirmation. Please pay for or cancel one before placing another.',
            $limit,
            $limit === 1 ? 'order' : 'orders',
        ));
    }

    public function errorCode(): string
    {
        return 'TOO_MANY_OPEN_ORDERS';
    }
}
