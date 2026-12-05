<?php

declare(strict_types=1);

namespace Florex\Delivery\Actions;

use Florex\Delivery\Models\DeliveryBlackoutDate;
use Florex\Delivery\Repositories\Admin\BlackoutDateAdminRepository;

/**
 * Re-opens a blacked-out date for new bookings.
 */
final class RemoveBlackoutDateAction
{
    public function __construct(private readonly BlackoutDateAdminRepository $blackouts) {}

    public function handle(DeliveryBlackoutDate $day): void
    {
        $this->blackouts->delete($day);
    }
}
