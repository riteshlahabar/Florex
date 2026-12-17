<?php

declare(strict_types=1);

namespace Florex\Payments\Support;

/**
 * Whether online payment can be offered at all. Until the client's Razorpay
 * keys are in .env, checkout offers cash on delivery only - an online order
 * that can never be paid would just expire after holding stock for 15 minutes.
 */
final class RazorpayConfig
{
    public static function isConfigured(): bool
    {
        return filled(config('services.razorpay.key_id')) && filled(config('services.razorpay.key_secret'));
    }
}
