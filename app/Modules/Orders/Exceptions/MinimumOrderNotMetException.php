<?php

declare(strict_types=1);

namespace Florex\Orders\Exceptions;

use App\Support\Exceptions\DomainRuleException;
use App\Support\Money;

/**
 * The cart is below the admin's minimum order amount. Checkout is blocked
 * until more is added.
 */
class MinimumOrderNotMetException extends DomainRuleException
{
    private function __construct(public readonly Money $minimum, string $message)
    {
        parent::__construct($message);
    }

    public static function below(Money $minimum): self
    {
        return new self($minimum, 'The minimum order is '.$minimum->format().'. Please add a little more to your cart.');
    }

    public function errorCode(): string
    {
        return 'MINIMUM_ORDER_NOT_MET';
    }

    /**
     * @return array<string, mixed>
     */
    public function toErrorArray(): array
    {
        return [...parent::toErrorArray(), 'minimum_order' => $this->minimum->toArray()];
    }
}
