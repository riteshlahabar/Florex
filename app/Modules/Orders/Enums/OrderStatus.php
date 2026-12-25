<?php

declare(strict_types=1);

namespace Florex\Orders\Enums;

/**
 * The order state machine - fulfilment only. Money lives in PaymentStatus and
 * moves independently: an order is never "pending payment", "paid", "payment
 * failed" or "refunded" here.
 *
 * Every new order starts awaiting_confirmation, is confirmed by its verified
 * payment and expires if it is not paid in time.
 *
 * Quality check and delivery assigned are optional steps: an order may skip them,
 * so orders already in progress carry on as before.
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
    case QualityCheck = 'quality_check';
    case Packed = 'packed';
    case DeliveryAssigned = 'delivery_assigned';
    case Dispatched = 'dispatched';
    case DeliveryFailed = 'delivery_failed';
    case Delivered = 'delivered';
    case Completed = 'completed';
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
            self::Processing => [self::QualityCheck, self::Packed, self::Cancelled],
            self::QualityCheck => [self::Packed, self::Cancelled],
            self::Packed => [self::DeliveryAssigned, self::Dispatched, self::Cancelled],
            self::DeliveryAssigned => [self::Dispatched, self::Cancelled],
            self::Dispatched => [self::Delivered, self::DeliveryFailed],
            // Trying again belongs to delivery management (point 11), not built yet.
            self::DeliveryFailed => [self::Cancelled],
            self::Delivered => [self::Completed],
            self::Completed, self::Rejected, self::Cancelled, self::Expired => [],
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
        return [
            self::Processing, self::QualityCheck, self::Packed, self::DeliveryAssigned,
            self::Dispatched, self::Delivered, self::DeliveryFailed, self::Completed,
        ];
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
        return [
            self::AwaitingConfirmation, self::Confirmed, self::Processing, self::QualityCheck,
            self::Packed, self::DeliveryAssigned, self::DeliveryFailed,
        ];
    }

    /**
     * States in which the customer can only ask an admin to cancel.
     *
     * @return array<int, self>
     */
    public static function cancellationRequestStatuses(): array
    {
        return [self::Processing, self::QualityCheck, self::Packed, self::DeliveryAssigned];
    }

    /**
     * Accepted and still on its way - the customer dashboard's "in progress" count.
     * A failed delivery is still open: FLOREX has to follow it up.
     *
     * @return array<int, self>
     */
    public static function inProgressStatuses(): array
    {
        return [
            self::AwaitingConfirmation, self::Confirmed, self::Processing, self::QualityCheck,
            self::Packed, self::DeliveryAssigned, self::Dispatched, self::DeliveryFailed,
        ];
    }

    /**
     * The customer has the flowers, so they may review them.
     *
     * @return array<int, self>
     */
    public static function receivedStatuses(): array
    {
        return [self::Delivered, self::Completed];
    }

    public function isReceived(): bool
    {
        return in_array($this, self::receivedStatuses(), true);
    }

    /**
     * The status the API reports. The app only knows the values it was released
     * with and shows any other as just placed, so each step added on 25-12-2026
     * reports the known step it belongs to; `status_label` names the exact one.
     */
    public function apiValue(): string
    {
        return match ($this) {
            self::QualityCheck => self::Processing->value,
            self::DeliveryAssigned => self::Packed->value,
            self::DeliveryFailed => self::Dispatched->value,
            self::Completed => self::Delivered->value,
            default => $this->value,
        };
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
