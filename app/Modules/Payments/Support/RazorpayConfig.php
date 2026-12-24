<?php

declare(strict_types=1);

namespace Florex\Payments\Support;

use Illuminate\Support\Facades\Log;

/**
 * The single place that decides how orders are paid:
 *
 * - real payments: `services.razorpay.enabled` (RAZORPAY_ENABLED) and the key
 *   id and secret. Keys alone never open payment.
 * - bypass (RAZORPAY_BYPASS, decision D23): no keys needed, no money taken, the
 *   server records a test payment. It wins over real payments, except with a
 *   live key - then it is ignored, or a live shop would give flowers away.
 *
 * With neither, no order can be placed: one that can never be paid would just
 * expire after holding stock.
 */
final class RazorpayConfig
{
    private const string LIVE_PREFIX = 'rzp_live_';

    /** Whether an order can be placed at all. */
    public static function isOpen(): bool
    {
        return self::isBypassed() || self::isConfigured();
    }

    /** Whether new orders are paid for real through Razorpay. */
    public static function takesRealPayments(): bool
    {
        return self::isConfigured() && ! self::isBypassed();
    }

    /**
     * Whether Razorpay may be called. Independent of `enabled`, so refunds
     * still go out after online payment is switched off.
     */
    public static function canCallGateway(): bool
    {
        return self::hasKeys() && ! self::isBypassed();
    }

    public static function isBypassed(): bool
    {
        if (! (bool) config('services.razorpay.bypass', false)) {
            return false;
        }

        if (self::isLive()) {
            // Once per request, not once per question.
            once(fn () => Log::warning('RAZORPAY_BYPASS is ignored because the Razorpay key is a live key. Set it to false.'));

            return false;
        }

        return true;
    }

    public static function isLive(): bool
    {
        return str_starts_with(self::keyId(), self::LIVE_PREFIX);
    }

    /** The public half of the key pair, the only one a client may see. */
    public static function keyId(): string
    {
        return trim((string) config('services.razorpay.key_id'));
    }

    public static function keySecret(): string
    {
        return trim((string) config('services.razorpay.key_secret'));
    }

    public static function webhookSecret(): string
    {
        return trim((string) config('services.razorpay.webhook_secret'));
    }

    private static function isConfigured(): bool
    {
        return (bool) config('services.razorpay.enabled', false) && self::hasKeys();
    }

    private static function hasKeys(): bool
    {
        return self::keyId() !== '' && self::keySecret() !== '';
    }

    private function __construct() {}
}
