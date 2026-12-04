<?php

declare(strict_types=1);

namespace Florex\Delivery\Data;

use Carbon\CarbonImmutable;
use Florex\Delivery\Models\DeliverySlot;

/**
 * A validated delivery schedule: a serviceable PIN, an eligible date and an
 * active slot, all checked together. Returned by ValidateDeliveryScheduleAction
 * so the order path cannot forget one of the three.
 */
final readonly class DeliverySchedule
{
    public function __construct(
        public ServiceabilityResult $serviceability,
        public CarbonImmutable $date,
        public DeliverySlot $slot,
    ) {}
}
