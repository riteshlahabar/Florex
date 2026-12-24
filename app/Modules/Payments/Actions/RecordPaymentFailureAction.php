<?php

declare(strict_types=1);

namespace Florex\Payments\Actions;

use Florex\Orders\Actions\MarkPaymentFailedAction;
use Florex\Payments\Data\GatewayPayment;
use Florex\Payments\Enums\PaymentStatus;
use Florex\Payments\Models\Payment;
use Florex\Payments\Repositories\PaymentRepository;
use Illuminate\Support\Facades\DB;

/**
 * An attempt failed. The Razorpay order stays open for another, and events can
 * arrive out of order, so a payment already verified is never touched.
 */
class RecordPaymentFailureAction
{
    public function __construct(
        private readonly PaymentRepository $payments,
        private readonly MarkPaymentFailedAction $markPaymentFailed,
    ) {}

    public function handle(Payment $payment, GatewayPayment $attempt): void
    {
        DB::transaction(function () use ($payment, $attempt): void {
            $locked = $this->payments->lockForUpdate($payment->id);

            if ($locked === null || $locked->order === null || $locked->verified_at !== null) {
                return;
            }

            $this->payments->update($locked, ['status' => PaymentStatus::Failed, 'raw_payload' => $attempt->raw]);
            $this->markPaymentFailed->handle($locked->order);
        });
    }
}
