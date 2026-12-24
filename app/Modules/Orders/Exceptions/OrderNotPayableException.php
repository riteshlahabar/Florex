<?php

declare(strict_types=1);

namespace Florex\Orders\Exceptions;

use App\Support\Exceptions\DomainRuleException;

/**
 * Pay now on an order that has nothing to pay, or no longer can be paid. The
 * code says which, so a client can stop offering it.
 */
class OrderNotPayableException extends DomainRuleException
{
    private function __construct(private readonly string $reason, string $message)
    {
        parent::__construct($message);
    }

    public static function alreadyPaid(): self
    {
        return new self('ORDER_ALREADY_PAID', 'This order is already paid.');
    }

    public static function expired(): self
    {
        return new self('ORDER_EXPIRED', 'The time to pay for this order is over. Please place a new order.');
    }

    public static function cancelled(): self
    {
        return new self('ORDER_CANCELLED', 'This order was cancelled and can no longer be paid.');
    }

    /** An order from before every order was paid online. */
    public static function notOnline(): self
    {
        return new self('ORDER_NOT_PAYABLE', 'This order is not paid online.');
    }

    public function errorCode(): string
    {
        return $this->reason;
    }
}
