<?php

declare(strict_types=1);

namespace Florex\Payments\Actions;

use App\Support\Money;
use Florex\Payments\Enums\PaymentStatus;
use Florex\Payments\Models\Payment;
use Florex\Payments\Repositories\PaymentRepository;

/**
 * Writes COD cash an admin collected as a captured cash payment, so payment
 * history, refunds and reports treat it like any other payment. Called by
 * Orders inside its own transaction.
 */
class RecordCashPaymentAction
{
    public function __construct(private readonly PaymentRepository $payments) {}

    public function handle(int $orderId, Money $amount, int $adminId): Payment
    {
        return $this->payments->create([
            'order_id' => $orderId,
            'amount_paise' => $amount->paise,
            'status' => PaymentStatus::Captured,
            'method' => Payment::METHOD_CASH,
            'raw_payload' => ['recorded_by_admin_id' => $adminId],
            'verified_at' => now(),
        ]);
    }
}
