<?php

declare(strict_types=1);

namespace Florex\Payments\Repositories;

use App\Support\Money;
use Florex\Payments\Data\GatewayRefund;
use Florex\Payments\Enums\RefundStatus;
use Florex\Payments\Models\Payment;
use Florex\Payments\Models\Refund;
use Illuminate\Database\Eloquent\Builder;

class RefundRepository
{
    /**
     * @param  int|null  $adminId  the member of staff who asked for it
     */
    public function createPending(Payment $payment, Money $amount, string $reason, ?int $adminId): Refund
    {
        return $payment->refunds()->create([
            // Cash collected on an old COD order and a test payment never go
            // back through Razorpay; everything else does.
            'method' => in_array($payment->method, [Payment::METHOD_CASH, Payment::METHOD_TEST], true) ? $payment->method : 'razorpay',
            'amount_paise' => $amount->paise,
            'status' => RefundStatus::Pending,
            'reason' => $reason,
            'processed_by' => $adminId,
        ]);
    }

    public function find(int $refundId): ?Refund
    {
        return Refund::query()->with('payment')->find($refundId);
    }

    public function lockForUpdate(int $refundId): ?Refund
    {
        return Refund::query()->with('payment')->whereKey($refundId)->lockForUpdate()->first();
    }

    /**
     * The refund a Razorpay event is about. Its id is not stored yet when the
     * event overtakes the answer to our own call; then it is the one still
     * waiting for that payment and amount. At most one waits at a time.
     */
    public function findForGateway(GatewayRefund $refund): ?Refund
    {
        return Refund::query()->where('razorpay_refund_id', $refund->id)->first()
            ?? Refund::query()
                ->whereNull('razorpay_refund_id')
                ->where('status', RefundStatus::Pending)
                ->where('amount_paise', $refund->amountPaise)
                ->whereHas('payment', fn (Builder $payment) => $payment->where('razorpay_payment_id', $refund->paymentId))
                ->first();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Refund $refund, array $attributes): void
    {
        $refund->update($attributes);
    }
}
