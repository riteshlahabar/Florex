<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentMethod;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Events\OrderPaymentFailed;
use Florex\Orders\Models\Order;
use Florex\Orders\Repositories\OrderRepository;
use Illuminate\Support\Facades\DB;

/**
 * An online payment attempt failed. Only the payment status changes: the order
 * stays awaiting confirmation so the customer can retry inside the payment
 * window, and it keeps its slot and stock until then. ExpireUnpaidOrdersAction
 * releases them if no payment ever succeeds.
 */
class MarkPaymentFailedAction
{
    public function __construct(private readonly OrderRepository $orders) {}

    public function handle(Order $order): Order
    {
        return DB::transaction(function () use ($order): Order {
            $locked = $this->orders->lockForUpdate((int) $order->getKey()) ?? $order;

            if ($locked->status !== OrderStatus::AwaitingConfirmation
                || $locked->payment_method !== PaymentMethod::Razorpay
                || $locked->payment_status === PaymentStatus::Paid) {
                return $locked;
            }

            $this->orders->update($locked, ['payment_status' => PaymentStatus::Failed]);

            $locked->refresh();

            event(new OrderPaymentFailed($locked));

            return $locked;
        });
    }
}
