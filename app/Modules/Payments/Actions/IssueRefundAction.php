<?php

declare(strict_types=1);

namespace Florex\Payments\Actions;

use Florex\Payments\Models\Refund;
use Florex\Payments\Repositories\PaymentRepository;

/**
 * Called by Orders when a paid order is rejected or cancelled, inside its
 * transaction and before it locks the order.
 *
 * An order with no verified payment has nothing to refund and returns null
 * rather than failing the rejection; so does one already refunded.
 */
class IssueRefundAction
{
    public function __construct(
        private readonly PaymentRepository $payments,
        private readonly CreateRefundAction $createRefund,
    ) {}

    /**
     * @param  int|null  $adminId  the member of staff who asked; null for a customer or the system
     */
    public function handle(int $orderId, string $reason, ?int $adminId = null): ?Refund
    {
        $payment = $this->payments->findVerifiedForOrder($orderId);
        $locked = $payment === null ? null : $this->payments->lockForUpdate($payment->id);

        return $locked === null ? null : $this->createRefund->handle($locked, $reason, $adminId);
    }
}
