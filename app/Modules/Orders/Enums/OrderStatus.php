<?php

declare(strict_types=1);

namespace Florex\Orders\Enums;

/**
 * The order state machine. Rule 3 puts payment before anything else, and rule 5
 * means a paid order is not a confirmed sale: it waits in awaiting_confirmation
 * until an admin accepts it.
 */
enum OrderStatus: string
{
    case PendingPayment = 'pending_payment';
    case Paid = 'paid';
    case AwaitingConfirmation = 'awaiting_confirmation';
    case Confirmed = 'confirmed';
    case Preparing = 'preparing';
    case OutForDelivery = 'out_for_delivery';
    case Delivered = 'delivered';
    case PaymentFailed = 'payment_failed';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';

    /**
     * The transition allow-list. Anything not listed here is an illegal jump.
     *
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::PendingPayment => [self::Paid, self::PaymentFailed, self::Cancelled],
            self::Paid => [self::AwaitingConfirmation],
            self::AwaitingConfirmation => [self::Confirmed, self::Rejected, self::Cancelled],
            self::Confirmed => [self::Preparing, self::Cancelled],
            self::Preparing => [self::OutForDelivery, self::Cancelled],
            self::OutForDelivery => [self::Delivered],
            self::Rejected, self::Cancelled => [self::Refunded],
            self::Delivered, self::PaymentFailed, self::Refunded => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    /**
     * Fulfilment moves an admin may make, in order.
     *
     * @return array<int, self>
     */
    public static function fulfilmentStatuses(): array
    {
        return [self::Preparing, self::OutForDelivery, self::Delivered];
    }

    /**
     * States in which a customer may still cancel, subject to the cutoff setting.
     *
     * @return array<int, self>
     */
    public static function cancellableStatuses(): array
    {
        return [self::AwaitingConfirmation, self::Confirmed];
    }

    /**
     * Paid and not undone - what counts as a sale on the dashboard. Rejected,
     * cancelled and refunded orders gave the money back.
     *
     * @return array<int, self>
     */
    public static function revenueStatuses(): array
    {
        return [self::Paid, self::AwaitingConfirmation, self::Confirmed, self::Preparing, self::OutForDelivery, self::Delivered];
    }

    /**
     * Paid and still on its way - the customer dashboard's "in progress" count.
     *
     * @return array<int, self>
     */
    public static function inProgressStatuses(): array
    {
        return [self::Paid, self::AwaitingConfirmation, self::Confirmed, self::Preparing, self::OutForDelivery];
    }

    /**
     * States that hold a delivery slot place, so cancelling them must release it.
     *
     * @return array<int, self>
     */
    public static function slotHoldingStatuses(): array
    {
        return [
            self::PendingPayment,
            self::Paid,
            self::AwaitingConfirmation,
            self::Confirmed,
            self::Preparing,
            self::OutForDelivery,
            self::Delivered,
        ];
    }
}
