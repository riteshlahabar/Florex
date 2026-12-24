<?php

declare(strict_types=1);

namespace Florex\Payments\Exceptions;

use App\Support\Exceptions\DomainRuleException;

/**
 * The signature is wrong, or the payment is not the one this order is waiting
 * for. The order stays unpaid.
 */
class PaymentVerificationFailedException extends DomainRuleException
{
    public static function make(): self
    {
        return new self('We could not verify this payment, so the order is not paid. If money left your account, please contact FLOREX.');
    }

    public function errorCode(): string
    {
        return 'PAYMENT_VERIFICATION_FAILED';
    }
}
