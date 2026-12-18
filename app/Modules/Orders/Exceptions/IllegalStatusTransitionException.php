<?php

declare(strict_types=1);

namespace Florex\Orders\Exceptions;

use App\Support\Exceptions\DomainRuleException;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Support\OrderStatusLabel;

/**
 * The state machine refused the move. Transitions are checked against an
 * allow-list so an order can never skip, for example, straight from
 * awaiting_confirmation to delivered.
 */
class IllegalStatusTransitionException extends DomainRuleException
{
    public static function between(OrderStatus $from, OrderStatus $to): self
    {
        return new self(sprintf(
            'This order is "%s" and cannot be changed to "%s".',
            OrderStatusLabel::for($from),
            OrderStatusLabel::for($to),
        ));
    }

    public function errorCode(): string
    {
        return 'ILLEGAL_STATUS_TRANSITION';
    }
}
