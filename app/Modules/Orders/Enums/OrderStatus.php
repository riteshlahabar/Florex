<?php

declare(strict_types=1);

namespace Florex\Orders\Enums;

/**
 * The order state machine - fulfilment only. Money lives in PaymentStatus and
 * moves independently: an order is never "pending payment", "paid", "payment
 * failed" or "refunded" here.
 *
 * Every new order starts awaiting_confirmation. An online (Razorpay) order is
 * confirmed by its verified payment and expires if it is not paid in time; a
 * COD order is confirmed by an admin and is rejected if not approved in time.
 *
 * Status history keeps the values it was written with, including retired ones
 * (pending_payment, paid, preparing, out_for_delivery, payment_failed,
 * refunded), so it is read as plain strings and never cast to this enum.
 */
enum OrderStatus: string
{
    case AwaitingConfirmation = 'awaiting_confirmation';
    case Confirmed = 'confirmed';
    case Processing = 'processing';
    case Packed = 'packed';
    case Dispatched = 'dispatched';
    case Delivered = 'delivered';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    /**
     * The transition allow-list. Anything not listed here is an illegal jump.
     *
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::AwaitingConfirmation => [self::Confirmed, self::Rejected, self::Cancelled, self::Expired],
            self::Confirmed => [self::Processing, self::Cancelled],
            self::Processing => [self::Packed, self::Cancelled],
            self::Packed => [self::Dispatched, self::Cancelled],
            self::Dispatched => [self::Delivered],
            self::Delivered, self::Rejected, self::Cancelled, self::Expired => [],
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
        return [self::Processing, self::Packed, self::Dispatched, self::Delivered];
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
     * States an admin may cancel from - including after processing started,
     * which is how a customer's cancellation request is approved.
     *
     * @return array<int, self>
     */
    public static function adminCancellableStatuses(): array
    {
        return [self::AwaitingConfirmation, self::Confirmed, self::Processing, self::Packed];
    }

    /**
     * States in which the customer can only ask an admin to cancel.
     *
     * @return array<int, self>
     */
    public static function cancellationRequestStatuses(): array
    {
        return [self::Processing, self::Packed];
    }

    /**
     * Accepted and still on its way - the customer dashboard's "in progress" count.
     *
     * @return array<int, self>
     */
    public static function inProgressStatuses(): array
    {
        return [self::AwaitingConfirmation, self::Confirmed, self::Processing, self::Packed, self::Dispatched];
    }

    /**
     * Still going - the app's "My order" tab (`GET /orders?status=active`).
     * The same set as inProgressStatuses(); everything else is past.
     */
    public function isActive(): bool
    {
        return in_array($this, self::inProgressStatuses(), true);
    }

    /**
     * @return array<int, string>
     */
    public static function activeValues(): array
    {
        return array_map(fn (self $status): string => $status->value, self::inProgressStatuses());
    }
}
