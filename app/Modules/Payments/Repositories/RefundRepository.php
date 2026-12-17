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
            // A cash payment is refunded in cash by hand; anything else goes
            // back through Razorpay.
            'method' => $payment->method === Payment::METHOD_CASH ? Payment::METHOD_CASH : 'razorpay',
            'amount_paise' => $amount->paise,
            'status' => RefundStatus::Pending,
            'reason' => $reason,
        ]);
    }

    public function pendingForOrder(int $orderId): ?Refund
    {
        return Refund::query()
            ->where('status', RefundStatus::Pending)
            ->whereHas('payment', fn ($payment) => $payment->where('order_id', $orderId))
            ->latest('id')
            ->first();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Refund $refund, array $attributes): void
    {
        $refund->forceFill($attributes)->save();
    }
}
