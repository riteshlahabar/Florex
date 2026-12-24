<?php

declare(strict_types=1);

namespace Florex\Orders\Support;

use App\Support\Dates;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentMethod;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Models\Order;

/**
 * What the website tells a customer whose order is not a paid, running one, so
 * no page thanks them for an order that was never paid. Null for every other
 * order: there is nothing to add.
 */
class OrderPaymentPrompt
{
    public function __construct(private readonly PaymentWindow $window) {}

    /**
     * @return array{title: string, text: string, payable: bool}|null
     */
    public function for(Order $order): ?array
    {
        if ($order->payment_method !== PaymentMethod::Razorpay) {
            return null;
        }

        if (OrderAwaitsPayment::check($order) && ! $this->window->hasClosed($order)) {
            return $this->due($order);
        }

        return match ($order->status) {
            // Past the window but not swept yet reads the same as expired.
            OrderStatus::AwaitingConfirmation => OrderAwaitsPayment::check($order) ? $this->expired($order) : null,
            OrderStatus::Expired => $this->expired($order),
            OrderStatus::Cancelled, OrderStatus::Rejected => $this->closed('This order was cancelled', $order),
            default => null,
        };
    }

    /**
     * @return array{title: string, text: string, payable: bool}
     */
    private function due(Order $order): array
    {
        $deadline = Dates::dateTime($this->window->closesAt($order));
        $failed = $order->payment_status === PaymentStatus::Failed;

        return [
            'title' => $failed ? 'Your payment did not go through' : 'Please complete your payment',
            'text' => ($failed ? 'Please try again. ' : 'Your order is saved but not paid yet. ')
                ."Pay by {$deadline}, or the order expires.",
            'payable' => true,
        ];
    }

    /**
     * @return array{title: string, text: string, payable: bool}
     */
    private function expired(Order $order): array
    {
        return $this->closed('This order has expired', $order, 'It was not paid in time. Please place a new order.');
    }

    /**
     * @return array{title: string, text: string, payable: bool}
     */
    private function closed(string $title, Order $order, string $unpaid = 'No payment was taken for it.'): array
    {
        $text = match ($order->payment_status) {
            PaymentStatus::Paid => 'Your payment reached us after the order had closed. FLOREX will contact you about it.',
            PaymentStatus::RefundPending => 'Your refund is on its way.',
            PaymentStatus::Refunded, PaymentStatus::PartiallyRefunded => 'Your payment has been refunded.',
            default => $unpaid,
        };

        return ['title' => $title, 'text' => $text, 'payable' => false];
    }
}
