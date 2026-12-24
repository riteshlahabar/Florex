<?php

declare(strict_types=1);

namespace Florex\Payments\Jobs;

use Florex\Payments\Actions\SendRefundAction;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Sends one recorded refund to Razorpay. Safe to run again: the refund carries
 * an idempotency key. Out of tries it lands in failed_jobs with the refund
 * still pending; `queue:retry` sends it.
 */
class SendRefundJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public function __construct(public readonly int $refundId) {}

    /**
     * @return array<int, int> seconds
     */
    public function backoff(): array
    {
        return [60, 300, 900, 3600];
    }

    public function handle(SendRefundAction $sendRefund): void
    {
        $sendRefund->handle($this->refundId);
    }
}
