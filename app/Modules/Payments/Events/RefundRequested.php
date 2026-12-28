<?php

declare(strict_types=1);

namespace Florex\Payments\Events;

use Florex\Payments\Models\Refund;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * Staff asked for a payment to be returned. Not raised when an order is
 * cancelled or rejected: that message already tells the customer of the refund.
 */
class RefundRequested implements ShouldDispatchAfterCommit
{
    public function __construct(public readonly Refund $refund) {}
}
