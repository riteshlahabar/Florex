<?php

declare(strict_types=1);

namespace Florex\Orders\Data;

use Carbon\CarbonImmutable;

/**
 * Proof of delivery: who took the flowers, when, and anything worth noting.
 */
final readonly class DeliveryProof
{
    public function __construct(
        public string $receivedBy,
        public CarbonImmutable $deliveredAt,
        public ?string $remarks = null,
    ) {}
}
