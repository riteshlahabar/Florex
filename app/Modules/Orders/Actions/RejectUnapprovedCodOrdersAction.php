<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Content\Repositories\SettingsRepository;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentMethod;
use Florex\Orders\Repositories\OrderRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * A COD order an admin has not approved within `orders.cod_approval_minutes`
 * (default 30) is rejected automatically, releasing its slot, coupon and
 * stock. Locked and re-checked per order, so an approval racing the job wins
 * cleanly and nothing is released twice.
 */
class RejectUnapprovedCodOrdersAction
{
    public const WINDOW_SETTING = 'orders.cod_approval_minutes';

    public const REASON = 'Not approved in time - please place the order again.';

    public function __construct(
        private readonly OrderRepository $orders,
        private readonly RejectOrderAction $reject,
        private readonly SettingsRepository $settings,
    ) {}

    public function handle(): int
    {
        $cutoff = Carbon::now()->subMinutes(max(1, $this->settings->integer(self::WINDOW_SETTING, 30)));
        $rejected = 0;

        foreach ($this->orders->unapprovedCodOrderIdsPlacedBefore($cutoff) as $orderId) {
            $rejected += DB::transaction(function () use ($orderId, $cutoff): int {
                $order = $this->orders->lockForUpdate($orderId);

                if ($order === null
                    || $order->status !== OrderStatus::AwaitingConfirmation
                    || $order->payment_method !== PaymentMethod::Cod
                    || $order->placed_at === null
                    || $order->placed_at->greaterThan($cutoff)) {
                    return 0;
                }

                $this->reject->handle($order, null, self::REASON);

                return 1;
            });
        }

        return $rejected;
    }
}
