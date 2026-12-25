<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Orders\Models\Order;
use Florex\Orders\Repositories\DeliveryRecordRepository;

/**
 * Which delivery attempt the order is on: 1 until one fails. Notifications uses
 * it so a second attempt's messages are not skipped as repeats of the first's.
 */
class GetDeliveryAttemptNumberAction
{
    public function __construct(private readonly DeliveryRecordRepository $records) {}

    public function handle(Order $order): int
    {
        return $this->records->failedAttemptCount((int) $order->getKey()) + 1;
    }
}
