<?php

declare(strict_types=1);

namespace Florex\Payments\Support;

use App\Support\Money;
use Florex\Payments\Enums\RefundStatus;
use Florex\Payments\Models\Payment;

/**
 * What is left of a payment to give back: its recorded amount less every refund
 * asked for. A failed refund returned nothing, so it does not count.
 *
 * Reads the payment's loaded refunds. Before money moves, load them after the
 * payment's row is locked.
 */
final class RefundableAmount
{
    public static function of(Payment $payment): Money
    {
        $left = $payment->amount_paise;

        foreach ($payment->refunds as $refund) {
            if ($refund->status !== RefundStatus::Failed) {
                $left = $left->minus($refund->amount_paise);
            }
        }

        return $left->isNegative() ? Money::zero() : $left;
    }

    private function __construct() {}
}
