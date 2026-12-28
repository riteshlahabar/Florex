<?php

declare(strict_types=1);

namespace Florex\Notifications\Enums;

/**
 * Every notifiable moment in the system, and the channels it reaches by
 * default.
 *
 * `defaultChannels()` is exactly that - a **default**. What actually fires is
 * the set of active `notification_templates` rows for the event, so an admin
 * turns a channel off by deactivating its row. The matrix here is only what a
 * fresh install is seeded with; see docs/02-modules/notifications/actions.md.
 */
enum NotificationEvent: string
{
    // Customer events.
    case OrderPlaced = 'order.placed';
    case OrderConfirmed = 'order.confirmed';
    case OrderProcessing = 'order.processing';
    case OrderRejected = 'order.rejected';
    case PaymentSuccess = 'payment.success';
    case PaymentFailed = 'payment.failed';
    case DeliveryReminder = 'delivery.reminder';
    case OrderOutForDelivery = 'order.out_for_delivery';
    case OrderDelivered = 'order.delivered';
    case OrderCancelled = 'order.cancelled';
    case RefundRequested = 'refund.requested';
    case RefundProcessed = 'refund.processed';
    case RefundFailed = 'refund.failed';
    case ReviewRequest = 'review.request';
    case QuestionAnswered = 'question.answered';
    case OfferCampaign = 'offer.campaign';

    case AccountRegistered = 'account.registered';
    case AccountApproved = 'account.approved';
    case AccountRejected = 'account.rejected';
    case AccountInfoRequested = 'account.info_requested';
    case AccountSuspended = 'account.suspended';
    case AccountReactivated = 'account.reactivated';

    // Admin alerts.
    case AdminCustomerPending = 'admin.customer.pending';
    case AdminOrderAwaitingConfirmation = 'admin.order.awaiting_confirmation';
    case AdminPaymentReceived = 'admin.payment.received';
    case AdminOrderCancelled = 'admin.order.cancelled';
    case AdminCancellationRequested = 'admin.order.cancellation_requested';
    case AdminRefundFailed = 'admin.refund.failed';
    case AdminSlotNearCapacity = 'admin.slot.near_capacity';
    case AdminStockLow = 'admin.stock.low';
    case AdminReviewPending = 'admin.review.pending';
    case AdminContactSubmitted = 'admin.contact.submitted';
    case AdminQuestionPending = 'admin.question.pending';
    case AdminContentReported = 'admin.content.reported';

    /**
     * Whether the recipient is the customer or a FLOREX operator.
     */
    public function audience(): NotificationAudience
    {
        return str_starts_with($this->value, 'admin.')
            ? NotificationAudience::Admin
            : NotificationAudience::Customer;
    }

    /**
     * Marketing, which a customer may switch off.
     *
     * Everything else concerns money the customer has already paid, so it is
     * **not** optional - see the preferences section of
     * docs/02-modules/notifications/api.md.
     */
    public function isPromotional(): bool
    {
        return $this === self::OfferCampaign;
    }

    /**
     * The seeded default channel set for this event.
     *
     * Customer events all include `database`: the in-app notification centre is
     * the one place a customer can go back and re-read what they were told.
     *
     * @return array<int, NotificationChannel>
     */
    public function defaultChannels(): array
    {
        return match ($this) {
            self::OrderPlaced,
            self::OrderConfirmed,
            self::OrderRejected,
            self::OrderCancelled,
            self::RefundProcessed => [
                NotificationChannel::Database,
                NotificationChannel::Fcm,
                NotificationChannel::Mail,
                NotificationChannel::Sms,
                NotificationChannel::WhatsApp,
            ],

            self::PaymentSuccess,
            self::PaymentFailed,
            self::OrderProcessing,
            self::RefundRequested,
            self::RefundFailed,
            self::QuestionAnswered,
            self::OrderDelivered => [
                NotificationChannel::Database,
                NotificationChannel::Fcm,
                NotificationChannel::Mail,
            ],

            self::DeliveryReminder,
            self::OrderOutForDelivery => [
                NotificationChannel::Database,
                NotificationChannel::Fcm,
                NotificationChannel::Sms,
                NotificationChannel::WhatsApp,
            ],

            self::AccountRegistered,
            self::AccountApproved,
            self::AccountRejected,
            self::AccountInfoRequested,
            self::AccountSuspended,
            self::AccountReactivated => [
                NotificationChannel::Database,
                NotificationChannel::Fcm,
                NotificationChannel::Mail,
                NotificationChannel::WhatsApp,
            ],

            self::ReviewRequest => [
                NotificationChannel::Database,
                NotificationChannel::Fcm,
            ],

            self::OfferCampaign => [
                NotificationChannel::Fcm,
                NotificationChannel::Mail,
            ],

            // Admin alerts go to the operations inbox. There is no admin device
            // or in-app centre, so mail is the only channel.
            self::AdminCustomerPending,
            self::AdminOrderAwaitingConfirmation,
            self::AdminPaymentReceived,
            self::AdminOrderCancelled,
            self::AdminCancellationRequested,
            self::AdminRefundFailed,
            self::AdminSlotNearCapacity,
            self::AdminStockLow,
            self::AdminReviewPending,
            self::AdminContactSubmitted,
            self::AdminQuestionPending,
            self::AdminContentReported => [NotificationChannel::Mail],
        };
    }
}
