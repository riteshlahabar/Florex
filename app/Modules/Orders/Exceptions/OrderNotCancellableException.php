<?php

declare(strict_types=1);

namespace Florex\Orders\Exceptions;

use App\Support\Exceptions\DomainRuleException;

class OrderNotCancellableException extends DomainRuleException
{
    public static function becauseOfStatus(): self
    {
        return new self('This order can no longer be cancelled. Please contact us for help.');
    }

    public static function pastCutoff(int $cutoffHours): self
    {
        return new self(
            "Orders can only be cancelled up to {$cutoffHours} hours before the delivery date."
        );
    }

    public function errorCode(): string
    {
        return 'ORDER_NOT_CANCELLABLE';
    }
}
