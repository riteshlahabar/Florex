<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Orders\Exceptions\DeliveryRefusedException;
use Florex\Orders\Repositories\OrderRepository;
use Illuminate\Validation\ValidationException;

/**
 * Gives several orders to one delivery person. Each order is its own
 * transaction, so one that has moved on is left out and the rest still go.
 */
class AssignManyDeliveriesAction
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly AssignDeliveryStaffAction $assign,
    ) {}

    /**
     * @param  array<int, string>  $orderNumbers
     * @return array{assigned: int, refused: array<int, string>} how many, and the numbers left out
     *
     * @throws ValidationException when the person is switched off or unavailable
     */
    public function handle(array $orderNumbers, int $staffId, int $adminId): array
    {
        $assigned = 0;
        $refused = [];

        foreach ($this->orders->findManyByNumber($orderNumbers) as $order) {
            try {
                $this->assign->handle($order, $staffId, $adminId);
                $assigned++;
            } catch (DeliveryRefusedException) {
                $refused[] = $order->order_number;
            }
        }

        return ['assigned' => $assigned, 'refused' => $refused];
    }
}
