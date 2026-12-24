<?php

declare(strict_types=1);

namespace Florex\Payments\Repositories;

use DateTimeInterface;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Models\Order;
use Florex\Payments\Enums\PaymentStatus;
use Florex\Payments\Models\Payment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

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
     * Scoped to the owner of the order: somebody else's payment looks missing.
     */
    public function findByRazorpayOrderIdForUser(string $razorpayOrderId, int $userId): ?Payment
    {
        return Payment::query()
            ->where('razorpay_order_id', $razorpayOrderId)
            ->whereHas('order', fn (Builder $order) => $order->where('user_id', $userId))
            ->latest('id')
            ->first();
    }

    /**
     * The Razorpay order the customer can still pay, if one was opened. A
     * failed attempt leaves it open: Razorpay takes another on the same order.
     */
    public function findOpenForOrder(int $orderId): ?Payment
    {
        return Payment::query()
            ->where('order_id', $orderId)
            ->whereNotNull('razorpay_order_id')
            ->whereNull('verified_at')
            ->latest('id')
            ->first();
    }

    /**
     * Records an opened Razorpay order. Two taps on Pay now get the same
     * Razorpay order, so the FLOREX order's row is locked to keep one row for it.
     */
    public function open(Order $order, string $razorpayOrderId): Payment
    {
        return DB::transaction(function () use ($order, $razorpayOrderId): Payment {
            Order::query()->whereKey($order->id)->lockForUpdate()->first();

            return Payment::query()->firstOrCreate(
                ['order_id' => $order->id, 'razorpay_order_id' => $razorpayOrderId],
                ['amount_paise' => $order->total_paise->paise, 'status' => PaymentStatus::Created],
            );
        });
    }

    public function lockForUpdate(int $paymentId): ?Payment
    {
        return Payment::query()->whereKey($paymentId)->lockForUpdate()->first();
    }

    /**
     * Opened with Razorpay in this period and never verified: the customer may
     * have paid while both the client and the webhook failed to land. A failed
     * attempt counts too - another one on the same order may have gone through.
     *
     * @return Collection<int, Payment>
     */
    public function unverifiedBetween(DateTimeInterface $from, DateTimeInterface $to, bool $openOrdersOnly): Collection
    {
        return Payment::query()
            ->whereNotNull('razorpay_order_id')
            ->whereNull('verified_at')
            ->whereBetween('created_at', [$from, $to])
            ->when($openOrdersOnly, fn (Builder $query) => $query->whereHas(
                'order',
                fn (Builder $order) => $order->where('status', OrderStatus::AwaitingConfirmation),
            ))
            ->orderBy('id')
            ->get();
    }
}
