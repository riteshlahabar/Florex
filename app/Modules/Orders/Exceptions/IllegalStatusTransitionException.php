<?php

declare(strict_types=1);

namespace Florex\Orders\Exceptions;

use App\Support\Exceptions\DomainRuleException;
use Florex\Orders\Enums\OrderStatus;

/**
 * The state machine refused the move. Transitions are checked against an
 * allow-list so an order can never skip, for example, straight from
 * awaiting_confirmation to delivered.
 */
class IllegalStatusTransitionException extends DomainRuleException
{
    public static function between(OrderStatus $from, OrderStatus $to): self
    {
        return new self("An order cannot move from {$from->value} to {$to->value}.");
    }

    public function errorCode(): string
    {
        return 'ILLEGAL_STATUS_TRANSITION';
    }
}
