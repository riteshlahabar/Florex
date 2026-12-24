<?php

declare(strict_types=1);

namespace Florex\Orders\Exceptions;

use App\Support\Exceptions\DomainRuleException;

/**
 * Online payment cannot be taken: Razorpay is not enabled or its keys are not
 * configured. It is the only payment method, so no order can be placed.
 */
class OnlinePaymentUnavailableException extends DomainRuleException
{
    public static function make(): self
    {
        return new self('No payment method is open at the moment. Please contact FLOREX.');
    }

    public function errorCode(): string
    {
        return 'ONLINE_PAYMENT_UNAVAILABLE';
    }

    public function field(): ?string
    {
        return 'payment_method';
    }
}
