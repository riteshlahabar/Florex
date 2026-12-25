<?php

declare(strict_types=1);

namespace Florex\Orders\Repositories;

use Carbon\CarbonInterface;
use Florex\Orders\Data\DeliveryProof;
use Florex\Orders\Enums\DeliveryFailureReason;
use Florex\Orders\Enums\DeliveryOutcome;
use Florex\Orders\Models\DeliveryAssignment;
use Florex\Orders\Models\DeliveryAttempt;
use Florex\Orders\Models\Order;

/**
 * The delivery side of an order's history: who had it, and what came of each
 * attempt. Rows are only ever added.
 */
class DeliveryRecordRepository
{
    public function recordAssignment(Order $order, ?int $fromStaffId, ?int $toStaffId, int $adminId): DeliveryAssignment
    {
        return $order->deliveryAssignments()->create([
            'from_staff_id' => $fromStaffId,
            'to_staff_id' => $toStaffId,
            'assigned_by' => $adminId,
        ]);
    }

    public function recordDelivered(Order $order, DeliveryProof $proof, int $adminId): DeliveryAttempt
    {
        return $this->recordAttempt($order, $adminId, [
            'outcome' => DeliveryOutcome::Delivered,
            'received_by' => $proof->receivedBy,
            'remarks' => $proof->remarks,
            'attempted_at' => $proof->deliveredAt,
        ]);
    }

    public function recordFailed(
        Order $order,
        DeliveryFailureReason $reason,
        ?string $remarks,
        CarbonInterface $at,
        int $adminId,
    ): DeliveryAttempt {
        return $this->recordAttempt($order, $adminId, [
            'outcome' => DeliveryOutcome::Failed,
            'failure_reason' => $reason,
            'remarks' => $remarks,
            'attempted_at' => $at,
        ]);
    }

    public function failedAttemptCount(int $orderId): int
    {
        return DeliveryAttempt::query()
            ->where('order_id', $orderId)
            ->where('outcome', DeliveryOutcome::Failed)
            ->count();
    }

    /**
     * With the date, slot and person the order has at this moment.
     *
     * @param  array<string, mixed>  $result
     */
    private function recordAttempt(Order $order, int $adminId, array $result): DeliveryAttempt
    {
        return $order->deliveryAttempts()->create([
            'delivery_staff_id' => $order->delivery_staff_id,
            'delivery_date' => $order->delivery_date->format('Y-m-d'),
            'delivery_slot_id' => $order->delivery_slot_id,
            'recorded_by' => $adminId,
            ...$result,
        ]);
    }
}
