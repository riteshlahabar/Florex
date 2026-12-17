<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Content\Repositories\SettingsRepository;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentMethod;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Repositories\OrderRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Online orders not paid inside the payment window become expired: their
 * delivery slot place, coupon use and stock hold are given back, and the order row is kept
 * for the record.
 *
 * Safe to run repeatedly and concurrently with a late payment: each order is
 * locked and re-checked before anything changes, so an order paid a moment ago
 * is left alone and an order already expired is never released twice.
 */
class ExpireUnpaidOrdersAction
{
    public const WINDOW_SETTING = 'orders.payment_window_minutes';

    private const DEFAULT_WINDOW_MINUTES = 15;

    public function __construct(
        private readonly OrderRepository $orders,
        private readonly TransitionOrderStatusAction $transition,
        private readonly ReleaseOrderHoldsAction $releaseHolds,
        private readonly SettingsRepository $settings,
    ) {}

    /**
     * @return int how many orders were expired
     */
    public function handle(): int
    {
        $minutes = max(1, $this->settings->integer(self::WINDOW_SETTING, self::DEFAULT_WINDOW_MINUTES));
        $cutoff = Carbon::now()->subMinutes($minutes);
        $expired = 0;

        foreach ($this->orders->unpaidOrderIdsPlacedBefore($cutoff) as $orderId) {
            $expired += $this->expire($orderId, $cutoff) ? 1 : 0;
        }

        return $expired;
    }

    private function expire(int $orderId, Carbon $cutoff): bool
    {
        return DB::transaction(function () use ($orderId, $cutoff): bool {
            $order = $this->orders->lockForUpdate($orderId);

            if ($order === null
                || $order->status !== OrderStatus::AwaitingConfirmation
                || $order->payment_method !== PaymentMethod::Razorpay
                || $order->payment_status === PaymentStatus::Paid
                || $order->placed_at === null
                || $order->placed_at->greaterThan($cutoff)) {
                return false;
            }

            $this->releaseHolds->handle($order, $order->status);

            $this->transition->handle(
                $order,
                OrderStatus::Expired,
                'Payment was not completed in time.',
                null,
                ['expired_at' => Carbon::now()],
            );

            return true;
        });
    }
}
