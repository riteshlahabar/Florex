<?php

declare(strict_types=1);

namespace Florex\Notifications\Database\Seeders;

use Florex\Notifications\Enums\NotificationEvent;

/**
 * The seeded default wording, one entry per event.
 *
 * Separate from the seeder so neither file grows past reading length, and so
 * the copy can be read as copy. Every string here becomes an editable row - the
 * admin owns the words from the moment of install.
 *
 * `{{ variable }}` names come from OrderNotificationContext::variables() and the
 * listener that sends the event. An unknown one renders empty rather than
 * throwing, so a typo an admin leaves in a template can never abort an order
 * confirmation.
 */
final class NotificationTemplateCopy
{
    /**
     * @return array<string, array{subject: string, body: string}>
     */
    public static function all(): array
    {
        return [...self::orders(), ...self::delivery(), ...AccountTemplateCopy::all(), ...self::admin()];
    }

    /**
     * @return array<string, array{subject: string, body: string}>
     */
    private static function orders(): array
    {
        return [
            // Rule 5: "received", never "confirmed". It is not a sale yet.
            NotificationEvent::OrderPlaced->value => [
                'subject' => 'FLOREX has received order {{ order_number }}',
                'body' => "Thank you, {{ customer_name }}.\n\nWe have received order {{ order_number }} for {{ total }} and FLOREX is confirming stock now. We will tell you as soon as it is accepted.\n\nDelivery requested: {{ delivery_date }}, {{ delivery_slot }}.",
            ],
            NotificationEvent::OrderConfirmed->value => [
                'subject' => 'Your FLOREX order {{ order_number }} is confirmed',
                'body' => "Good news, {{ customer_name }}. FLOREX has confirmed order {{ order_number }}.\n\nIt will arrive on {{ delivery_date }} between {{ delivery_slot }} at {{ full_address }}.",
            ],
            NotificationEvent::OrderRejected->value => [
                'subject' => 'FLOREX could not accept order {{ order_number }}',
                'body' => "We are sorry, {{ customer_name }}. FLOREX could not accept order {{ order_number }}.\n\nReason: {{ reason }}\n\nYour payment of {{ total }} is being refunded in full and will reach your account within 5 to 7 working days.",
            ],
            NotificationEvent::OrderCancelled->value => [
                'subject' => 'Order {{ order_number }} has been cancelled',
                'body' => "Order {{ order_number }} has been cancelled.\n\n{{ reason }}\n\nAny amount paid is refunded in full and will reach your account within 5 to 7 working days.",
            ],
            NotificationEvent::OrderProcessing->value => [
                'subject' => 'We are preparing order {{ order_number }}',
                'body' => 'FLOREX has started preparing order {{ order_number }} for delivery on {{ delivery_date }}, {{ delivery_slot }}.',
            ],
            // A cancelled or refused order says this in its own message.
            NotificationEvent::RefundRequested->value => [
                'subject' => 'Refund started for order {{ order_number }}',
                'body' => "FLOREX is returning your payment of {{ total }} for order {{ order_number }}.\n\n{{ reason }}\n\nWe will tell you when the refund is issued.",
            ],
            NotificationEvent::RefundFailed->value => [
                'subject' => 'Refund delayed for order {{ order_number }}',
                'body' => 'The refund of {{ total }} for order {{ order_number }} has not gone through yet. FLOREX knows and will send it again. You do not need to do anything.',
            ],
            NotificationEvent::RefundProcessed->value => [
                'subject' => 'Refund issued for order {{ order_number }}',
                'body' => 'A refund of {{ total }} for order {{ order_number }} has been issued. It will reach your account within 5 to 7 working days.',
            ],
            NotificationEvent::PaymentSuccess->value => [
                'subject' => 'Payment received for order {{ order_number }}',
                'body' => 'We have received {{ total }} for order {{ order_number }}. {{ message }}',
            ],
            NotificationEvent::PaymentFailed->value => [
                'subject' => 'Payment for order {{ order_number }} did not go through',
                'body' => 'The payment for order {{ order_number }} did not go through, so the order is not confirmed. Open the order under My Orders to try again before its payment time ends. If your bank shows a charge, please contact FLOREX with the order number.',
            ],
        ];
    }

    /**
     * @return array<string, array{subject: string, body: string}>
     */
    private static function delivery(): array
    {
        return [
            // The most valuable notification in the system: FLOREX is an
            // advance pre-booking business and the customer booked weeks ago.
            NotificationEvent::DeliveryReminder->value => [
                'subject' => 'Your FLOREX flowers arrive tomorrow',
                'body' => "A reminder, {{ customer_name }}: order {{ order_number }} is out for delivery tomorrow, {{ delivery_date }}, between {{ delivery_slot }}.\n\nDelivering to {{ recipient_name }} at {{ full_address }}. Please make sure someone can receive it.",
            ],
            NotificationEvent::OrderOutForDelivery->value => [
                'subject' => 'Order {{ order_number }} is out for delivery',
                'body' => 'Order {{ order_number }} is on its way and will arrive between {{ delivery_slot }} today.',
            ],
            NotificationEvent::OrderDelivered->value => [
                'subject' => 'Order {{ order_number }} has been delivered',
                'body' => 'Order {{ order_number }} was delivered to {{ recipient_name }}. We hope the flowers are everything you hoped for.',
            ],
            NotificationEvent::ReviewRequest->value => [
                'subject' => 'How were your flowers?',
                'body' => 'Thank you for ordering from FLOREX. If you have a moment, tell us how order {{ order_number }} went - it helps other customers choose.',
            ],
            NotificationEvent::QuestionAnswered->value => [
                'subject' => 'FLOREX answered your question about {{ title }}',
                'body' => "Your question: {{ question }}\n\nFLOREX: {{ answer }}",
            ],
            // The only promotional event, and the only one a customer may
            // switch off. Its words come from the campaign, not from here.
            NotificationEvent::OfferCampaign->value => [
                'subject' => '{{ title }}',
                'body' => '{{ message }}',
            ],
        ];
    }

    /**
     * Operations alerts. The new-order one matters most: rule 5 means
     * a paid order waits for a human, and nothing else tells anyone it is there.
     *
     * @return array<string, array{subject: string, body: string}>
     */
    private static function admin(): array
    {
        return [
            NotificationEvent::AdminOrderAwaitingConfirmation->value => [
                'subject' => 'Confirmation needed: order {{ order_number }}',
                'body' => "Order {{ order_number }} is paid ({{ total }}) and waiting for confirmation.\n\nDelivery {{ delivery_date }}, {{ delivery_slot }}, PIN {{ pincode }}.\n\nThe customer has been charged and is waiting - confirm or cancel it under New orders on the admin dashboard.",
            ],
            NotificationEvent::AdminPaymentReceived->value => [
                'subject' => '{{ title }}: {{ order_number }}',
                'body' => "A payment of {{ total }} was received for order {{ order_number }}, delivery {{ delivery_date }}, {{ delivery_slot }}.\n\n{{ message }}",
            ],
            NotificationEvent::AdminOrderCancelled->value => [
                'subject' => 'Order {{ order_number }} cancelled by the customer',
                'body' => "The customer cancelled order {{ order_number }}, which was for delivery on {{ delivery_date }}, {{ delivery_slot }}.\n\nReason: {{ reason }}\n\nIf it was paid, the refund has been started.",
            ],
            NotificationEvent::AdminCancellationRequested->value => [
                'subject' => 'Cancellation asked for: order {{ order_number }}',
                'body' => "The customer asks to cancel order {{ order_number }}, for delivery on {{ delivery_date }}, {{ delivery_slot }}.\n\nReason: {{ reason }}\n\nApprove or decline it on the order in the admin panel.",
            ],
            NotificationEvent::AdminRefundFailed->value => [
                'subject' => 'Refund failed: order {{ order_number }}',
                'body' => 'Razorpay could not complete the refund of {{ total }} for order {{ order_number }}. Open Orders > Payments in the admin panel to send it again.',
            ],
            NotificationEvent::AdminSlotNearCapacity->value => [
                'subject' => 'Slot nearly full: {{ delivery_date }} {{ delivery_slot }}',
                'body' => 'The {{ delivery_slot }} slot on {{ delivery_date }} is nearly full. Raise its capacity or let it sell out.',
            ],
            NotificationEvent::AdminStockLow->value => [
                'subject' => 'Low stock: {{ title }}',
                'body' => '{{ message }}',
            ],
            NotificationEvent::AdminReviewPending->value => [
                'subject' => 'Reviews awaiting moderation',
                'body' => '{{ message }}',
            ],
            NotificationEvent::AdminContactSubmitted->value => [
                'subject' => 'Contact form: {{ title }}',
                'body' => '{{ message }}',
            ],
            NotificationEvent::AdminQuestionPending->value => [
                'subject' => 'Product question: {{ title }}',
                'body' => '{{ message }}',
            ],
            NotificationEvent::AdminContentReported->value => [
                'subject' => 'Reported content: {{ title }}',
                'body' => '{{ message }}',
            ],
        ];
    }
}
