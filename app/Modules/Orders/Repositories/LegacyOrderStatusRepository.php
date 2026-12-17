<?php

declare(strict_types=1);

namespace Florex\Orders\Repositories;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Raw reads and writes for the one-off order/payment status separation.
 *
 * Query builder, not Eloquent: the rows it reads still hold retired values
 * (paid, preparing, ...) that the OrderStatus cast would refuse to load.
 */
class LegacyOrderStatusRepository
{
    /**
     * Orders whose status or payment status still needs mapping.
     *
     * @param  array<int, string>  $legacyStatuses
     * @return Collection<int, object{id: int, status: string, payment_status: string, rejected_at: ?string, updated_at: ?string}>
     */
    public function rowsNeedingMapping(array $legacyStatuses, int $afterId, int $limit): Collection
    {
        return DB::table('orders')
            ->select(['id', 'status', 'payment_status', 'rejected_at', 'updated_at'])
            ->where('id', '>', $afterId)
            ->where(fn ($query) => $query
                ->whereIn('status', $legacyStatuses)
                ->orWhere('payment_status', 'refunded'))
            ->orderBy('id')
            ->limit($limit)
            ->get();
    }

    /**
     * Refund totals recorded against the order's verified payment.
     *
     * @return array{paid_paise: int, processed_paise: int, has_refund: bool}
     */
    public function refundSummary(int $orderId): array
    {
        $payment = DB::table('payments')
            ->where('order_id', $orderId)
            ->whereNotNull('verified_at')
            ->orderByDesc('id')
            ->first(['id', 'amount_paise']);

        if ($payment === null) {
            return ['paid_paise' => 0, 'processed_paise' => 0, 'has_refund' => false];
        }

        $refunds = DB::table('refunds')->where('payment_id', $payment->id);

        return [
            'paid_paise' => (int) $payment->amount_paise,
            'processed_paise' => (int) (clone $refunds)->where('status', 'processed')->sum('amount_paise'),
            'has_refund' => (clone $refunds)->exists(),
        ];
    }

    /**
     * Guarded by the old values, so a row changed since it was read is skipped
     * rather than overwritten.
     *
     * @param  array<string, mixed>  $changes
     */
    public function updateIfUnchanged(int $orderId, string $status, string $paymentStatus, array $changes): bool
    {
        return DB::table('orders')
            ->where('id', $orderId)
            ->where('status', $status)
            ->where('payment_status', $paymentStatus)
            ->update($changes) === 1;
    }

    public function couponRedemptionCount(int $orderId): int
    {
        return DB::table('coupon_redemptions')->where('order_id', $orderId)->count();
    }
}
