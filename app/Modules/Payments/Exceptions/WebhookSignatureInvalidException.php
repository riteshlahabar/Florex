<?php

declare(strict_types=1);

namespace Florex\Payments\Exceptions;

use App\Support\Exceptions\DomainRuleException;

/**
 * Not from Razorpay, or RAZORPAY_WEBHOOK_SECRET is wrong or not set.
 */
class WebhookSignatureInvalidException extends DomainRuleException
{
    public static function make(): self
    {
        return new self('The webhook signature is not valid.');
    }

    public function errorCode(): string
    {
        return 'WEBHOOK_SIGNATURE_INVALID';
    }
}
