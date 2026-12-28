<?php

declare(strict_types=1);

namespace Florex\Payments\Events;

use Florex\Payments\Models\Refund;

/**
 * The job that sends a refund to Razorpay ran out of tries: the refund stays
 * pending until somebody runs it again.
 */
class RefundNotSent
{
    public function __construct(public readonly Refund $refund) {}
}
