<?php

declare(strict_types=1);

namespace Florex\Orders\Events;

use Florex\Orders\Models\Order;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * An attempt to pay did not go through. The order still waits for its payment.
 */
class OrderPaymentFailed implements ShouldDispatchAfterCommit
{
    public function __construct(public readonly Order $order) {}
}
