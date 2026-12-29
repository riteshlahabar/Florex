<?php

declare(strict_types=1);

namespace Florex\Payments\Actions;

use Florex\Payments\Models\Refund;
use Florex\Payments\Repositories\RefundRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * Refunds that should have reached Razorpay by now. SendRefundJob tries for
 * about an hour and a half; after three hours nothing is trying any more,
 * whatever became of the job.
 */
class ListStuckRefundsAction
{
    private const STUCK_AFTER_HOURS = 3;

    /** Enough for one email round; the rest follow as these are solved. */
    private const LIMIT = 20;

    public function __construct(private readonly RefundRepository $refunds) {}

    /**
     * @return Collection<int, Refund>
     */
    public function handle(): Collection
    {
        return $this->refunds->unsentSince(Carbon::now()->subHours(self::STUCK_AFTER_HOURS), self::LIMIT);
    }
}
