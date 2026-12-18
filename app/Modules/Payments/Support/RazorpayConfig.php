<?php

declare(strict_types=1);

namespace Florex\Payments\Support;

/**
 * Whether online payment can be offered at all.
 *
 * Two conditions, both required:
 * - `services.razorpay.enabled` (env RAZORPAY_ENABLED, default false) - an
 *   explicit switch, because the Razorpay checkout and payment verification
 *   are not built yet. Keys being present must never, on their own, open a
 *   payment path that cannot be completed.
 * - the key id and secret.
 *
 * Until both hold, checkout offers cash on delivery only - an online order
 * that can never be paid would just expire after holding stock.
 */
final class RazorpayConfig
{
    public static function isConfigured(): bool
    {
        return (bool) config('services.razorpay.enabled', false)
            && filled(config('services.razorpay.key_id'))
            && filled(config('services.razorpay.key_secret'));
    }
}
