<?php

declare(strict_types=1);

namespace Florex\Cart\Exceptions;

use App\Support\Exceptions\DomainRuleException;

class CartEmptyException extends DomainRuleException
{
    public static function make(): self
    {
        return new self('Your cart is empty.');
    }

    public function errorCode(): string
    {
        return 'CART_EMPTY';
    }
}
