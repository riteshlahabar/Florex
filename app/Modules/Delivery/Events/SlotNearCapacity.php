<?php

declare(strict_types=1);

namespace Florex\Delivery\Events;

use Carbon\CarbonImmutable;
use Florex\Delivery\Models\DeliverySlot;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * A booking just took a slot on a date across the `delivery.near_full_percent`
 * threshold. Raised once per crossing, and only after the order's transaction
 * commits - a checkout that rolls back must not alert anyone.
 */
class SlotNearCapacity implements ShouldDispatchAfterCommit
{
    public function __construct(
        public readonly DeliverySlot $slot,
        public readonly CarbonImmutable $date,
        public readonly int $bookedCount,
    ) {}
}
