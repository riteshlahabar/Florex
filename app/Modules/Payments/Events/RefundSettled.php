<?php

declare(strict_types=1);

namespace Florex\Payments\Events;

use Florex\Payments\Models\Refund;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * Razorpay finished with a refund: its status is processed or failed.
 */
class RefundSettled implements ShouldDispatchAfterCommit
{
    public function __construct(public readonly Refund $refund) {}
}
