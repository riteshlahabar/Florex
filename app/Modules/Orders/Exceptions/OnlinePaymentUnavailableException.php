<?php

declare(strict_types=1);

namespace Florex\Orders\Exceptions;

use App\Support\Exceptions\DomainRuleException;

/**
 * Online payment cannot be taken: the Razorpay keys are not configured.
 *
 * An app built before cash on delivery sends no payment method, which means
 * online, and has no choice to offer - so the message says how to get one.
 */
class OnlinePaymentUnavailableException extends DomainRuleException
{
    public static function make(bool $codAvailable): self
    {
        return new self($codAvailable
            ? 'Online payment is not available yet. Please choose cash on delivery. If your app does not offer it, update the app or order on our website.'
            : 'No payment method is open at the moment. Please contact FLOREX.');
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
