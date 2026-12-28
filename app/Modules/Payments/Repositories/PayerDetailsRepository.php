<?php

declare(strict_types=1);

namespace Florex\Payments\Repositories;

use Florex\Payments\Models\Payment;
use Florex\Payments\Models\Refund;
use Florex\Payments\Models\WebhookEvent;
use Florex\Payments\Support\PayerDetails;
use Illuminate\Database\Eloquent\Builder;

/**
 * The stored Razorpay answers of one customer's payments.
 */
class PayerDetailsRepository
{
    public function eraseForUser(int $userId): void
    {
        $payments = Payment::query()
            ->whereHas('order', fn (Builder $order) => $order->where('user_id', $userId))
            ->get(['id', 'razorpay_order_id', 'raw_payload']);

        foreach ($payments as $payment) {
            if ($payment->raw_payload !== null) {
                $payment->update(['raw_payload' => PayerDetails::removedFrom($payment->raw_payload)]);
            }
        }

        // A cancelling customer's own words. A reason staff typed is kept.
        Refund::query()
            ->whereIn('payment_id', $payments->modelKeys())
            ->whereNull('processed_by')
            ->update(['reason' => null]);

        $this->eraseEvents($payments->pluck('razorpay_order_id')->filter()->unique()->values()->all());
    }

    /**
     * An event row has no order of its own, so it is found by the Razorpay order
     * inside it.
     *
     * @param  array<int, string>  $razorpayOrderIds
     */
    private function eraseEvents(array $razorpayOrderIds): void
    {
        if ($razorpayOrderIds === []) {
            return;
        }

        WebhookEvent::query()
            ->whereIn('payload->payload->payment->entity->order_id', $razorpayOrderIds)
            ->get()
            ->each(fn (WebhookEvent $event) => $event->update(['payload' => PayerDetails::removedFrom($event->payload)]));
    }
}
