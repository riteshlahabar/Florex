<?php

declare(strict_types=1);

namespace Florex\Delivery\Actions;

use Florex\Delivery\Models\DeliverySlotClosure;
use Florex\Delivery\Repositories\SlotClosureRepository;

/**
 * Lets a closed slot take bookings on that date again.
 */
final class ReopenSlotAction
{
    public function __construct(private readonly SlotClosureRepository $closures) {}

    public function handle(DeliverySlotClosure $closure): void
    {
        $this->closures->reopen($closure);
    }
}
