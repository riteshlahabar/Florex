<?php

declare(strict_types=1);

namespace Florex\Payments\Repositories;

use DateTimeInterface;
use Florex\Payments\Enums\PaymentStatus;
use Florex\Payments\Models\Payment;
use Illuminate\Database\Eloquent\Collection;

class PaymentRepository
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Payment
    {
        return Payment::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Payment $payment, array $attributes): void
    {
        $payment->update($attributes);
    }

    /**
     * The verified payment for an order. verified_at is the only proof of
     * payment, so a row without it is not a payment at all.
     */
    public function findVerifiedForOrder(int $orderId): ?Payment
    {
        return Payment::query()
            ->where('order_id', $orderId)
            ->whereNotNull('verified_at')
            ->latest('id')
            ->first();
    }

    public function findByRazorpayOrderId(string $razorpayOrderId): ?Payment
    {
        return Payment::query()
            ->where('razorpay_order_id', $razorpayOrderId)
            ->latest('id')
            ->first();
    }

    /**
     * Payments still sitting in created past a timeout - the reconciliation
     * sweep that catches a customer who paid while both the client and the
     * webhook failed to land.
     *
     * @return Collection<int, Payment>
     */
    public function stuckInCreatedSince(DateTimeInterface $before): Collection
    {
        return Payment::query()
            ->where('status', PaymentStatus::Created)
            ->whereNull('verified_at')
            ->where('created_at', '<', $before)
            ->get();
    }
}
