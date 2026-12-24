<?php

declare(strict_types=1);

namespace Florex\Payments\Repositories;

use App\Support\Money;
use Florex\Payments\Enums\RefundStatus;
use Florex\Payments\Models\Payment;
use Florex\Payments\Models\Refund;

class RefundRepository
{
    public function existsForPayment(int $paymentId): bool
    {
        return Refund::query()->where('payment_id', $paymentId)->exists();
    }

    public function createPending(Payment $payment, Money $amount, string $reason): Refund
    {
        return $payment->refunds()->create([
            // Cash collected on an old COD order never goes back through
            // Razorpay; everything else does.
            'method' => $payment->method === Payment::METHOD_CASH ? Payment::METHOD_CASH : 'razorpay',
            'amount_paise' => $amount->paise,
            'status' => RefundStatus::Pending,
            'reason' => $reason,
        ]);
    }
}
