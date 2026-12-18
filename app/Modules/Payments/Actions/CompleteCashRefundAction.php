<?php

declare(strict_types=1);

namespace Florex\Payments\Actions;

use App\Support\Money;
use Carbon\CarbonImmutable;
use Florex\Payments\Enums\PaymentStatus;
use Florex\Payments\Enums\RefundStatus;
use Florex\Payments\Models\Refund;
use Florex\Payments\Repositories\PaymentRepository;
use Florex\Payments\Repositories\RefundRepository;

/**
 * Marks a pending cash refund as handed back: amount, date, admin and an
 * optional note go on the refund row, and the payment reads refunded when the
 * whole collected amount was returned. Returns whether it was a full refund.
 *
 * The caller (Orders) checks the refund is a cash one and the amount is within
 * what was collected, and wraps this in its transaction.
 */
class CompleteCashRefundAction
{
    public function __construct(
        private readonly RefundRepository $refunds,
        private readonly PaymentRepository $payments,
    ) {}

    public function handle(Refund $refund, Money $amount, CarbonImmutable $refundedOn, int $adminId, ?string $note): bool
    {
        $full = $amount->paise >= $refund->payment->amount_paise->paise;

        $this->refunds->update($refund, [
            'amount_paise' => $amount->paise,
            'status' => RefundStatus::Processed,
            'processed_at' => $refundedOn,
            'processed_by' => $adminId,
            'reason' => trim($refund->reason.($note ? ' | '.$note : '')),
        ]);

        if ($full) {
            $this->payments->update($refund->payment, ['status' => PaymentStatus::Refunded]);
        }

        return $full;
    }
}
