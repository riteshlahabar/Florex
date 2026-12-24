<?php

declare(strict_types=1);

namespace Florex\Payments\Exceptions;

use App\Support\Exceptions\DomainRuleException;

/**
 * The payment is genuine but Razorpay has not said it is captured yet, or could
 * not be asked. The webhook or the reconciliation settles it.
 */
class PaymentPendingException extends DomainRuleException
{
    public static function make(): self
    {
        return new self('We are still checking your payment with the bank. Please do not pay again - this page will show it in a few minutes.');
    }

    public function errorCode(): string
    {
        return 'PAYMENT_PENDING';
    }
}
