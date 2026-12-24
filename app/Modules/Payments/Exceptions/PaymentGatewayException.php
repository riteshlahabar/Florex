<?php

declare(strict_types=1);

namespace Florex\Payments\Exceptions;

use RuntimeException;

/**
 * Razorpay could not be reached or refused the call. The message is for the
 * log: it holds what Razorpay said, never a key or a request header.
 */
class PaymentGatewayException extends RuntimeException
{
    public static function notAvailable(): self
    {
        return new self('Razorpay was not called: its keys are not set, or RAZORPAY_BYPASS is on.');
    }

    public static function unreachable(string $operation): self
    {
        return new self("Razorpay could not be reached ({$operation}).");
    }

    public static function refused(string $operation, int $status, string $reason): self
    {
        return new self("Razorpay refused to {$operation} (HTTP {$status}): {$reason}", $status);
    }
}
