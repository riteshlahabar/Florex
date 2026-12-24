<?php

declare(strict_types=1);

namespace Florex\Payments\Support;

/**
 * Razorpay's two HMAC SHA256 signatures, compared in constant time. A blank
 * secret never verifies: anyone can compute an HMAC with an empty key.
 */
final class RazorpaySignature
{
    /** What Checkout hands the client after a payment. */
    public static function isValidPayment(string $razorpayOrderId, string $razorpayPaymentId, string $signature): bool
    {
        return self::matches($razorpayOrderId.'|'.$razorpayPaymentId, $signature, RazorpayConfig::keySecret());
    }

    /** Over the raw, unparsed request body. */
    public static function isValidWebhook(string $rawBody, string $signature): bool
    {
        return self::matches($rawBody, $signature, RazorpayConfig::webhookSecret());
    }

    private static function matches(string $message, string $signature, string $secret): bool
    {
        return $secret !== '' && hash_equals(hash_hmac('sha256', $message, $secret), $signature);
    }

    private function __construct() {}
}
