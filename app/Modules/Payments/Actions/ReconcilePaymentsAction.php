<?php

declare(strict_types=1);

namespace Florex\Payments\Actions;

use Florex\Payments\Repositories\PaymentRepository;
use Florex\Payments\Support\RazorpayConfig;
use Illuminate\Support\Carbon;

/**
 * The scheduled safety net for a customer who paid while both the client and
 * the webhook failed to land: checks payments still unverified with Razorpay.
 */
class ReconcilePaymentsAction
{
    /** Younger ones are most likely still being paid. */
    private const int SETTLING_MINUTES = 3;

    private const int LOOK_BACK_HOURS = 24;

    public function __construct(
        private readonly PaymentRepository $payments,
        private readonly ReconcileOrderPaymentAction $reconcileOrder,
    ) {}

    /**
     * @param  bool  $includeEnded  also orders that expired or were cancelled, whose
     *                              late payment has to reach an admin
     * @return int how many payments were settled
     */
    public function handle(bool $includeEnded = false): int
    {
        if (! RazorpayConfig::canCallGateway()) {
            return 0;
        }

        $unverified = $this->payments->unverifiedBetween(
            Carbon::now()->subHours(self::LOOK_BACK_HOURS),
            Carbon::now()->subMinutes(self::SETTLING_MINUTES),
            openOrdersOnly: ! $includeEnded,
        );

        return $unverified
            ->pluck('order_id')
            ->unique()
            ->filter(fn (int $orderId): bool => $this->reconcileOrder->handle($orderId))
            ->count();
    }
}
