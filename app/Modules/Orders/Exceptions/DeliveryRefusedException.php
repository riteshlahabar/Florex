<?php

declare(strict_types=1);

namespace Florex\Orders\Exceptions;

use App\Support\Exceptions\DomainRuleException;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Support\OrderStatusLabel;

/**
 * A delivery step staff asked for that the order does not allow now.
 */
class DeliveryRefusedException extends DomainRuleException
{
    private ?string $input = null;

    public static function notAssignable(OrderStatus $status): self
    {
        return new self(sprintf(
            'This order is "%s". Only a packed order that is not delivered yet can be given to a delivery person.',
            OrderStatusLabel::for($status),
        ));
    }

    public static function dayHasPassed(string $date): self
    {
        return new self("The delivery day {$date} has passed. Reschedule the delivery instead.");
    }

    public static function deliveredBeforeOrdered(): self
    {
        $refused = new self('The delivery time cannot be before the order was placed.');
        $refused->input = 'delivered_at';

        return $refused;
    }

    public function errorCode(): string
    {
        return 'DELIVERY_STEP_REFUSED';
    }

    public function field(): ?string
    {
        return $this->input;
    }
}
