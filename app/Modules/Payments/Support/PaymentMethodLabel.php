<?php

declare(strict_types=1);

namespace Florex\Payments\Support;

use Florex\Payments\Models\Payment;
use Illuminate\Support\Str;

/**
 * A payment's method in words, for staff. Razorpay names the method, so one it
 * adds later is shown as it is spelled.
 */
final class PaymentMethodLabel
{
    /** @var array<string, string> */
    private const array LABELS = [
        'upi' => 'UPI',
        'card' => 'Card',
        'netbanking' => 'Net banking',
        'wallet' => 'Wallet',
        'emi' => 'EMI',
        'paylater' => 'Pay later',
        Payment::METHOD_TEST => 'Test - no money taken',
        Payment::METHOD_CASH => 'Cash (old order)',
    ];

    public static function for(?string $method): string
    {
        if ($method === null || $method === '') {
            return 'Not known yet';
        }

        return self::LABELS[$method] ?? Str::headline($method);
    }

    /**
     * @return array<string, string> value => label
     */
    public static function options(): array
    {
        return self::LABELS;
    }

    private function __construct() {}
}
