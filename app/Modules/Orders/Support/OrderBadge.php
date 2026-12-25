<?php

declare(strict_types=1);

namespace Florex\Orders\Support;

use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentStatus;

/**
 * Cuba badge colours for an order's two statuses in the admin panel. Colour only:
 * green once settled, red when the sale or the money is off, amber while someone
 * must act, grey when there is nothing left to do.
 */
final class OrderBadge
{
    public static function status(OrderStatus $status): string
    {
        return match ($status) {
            OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::QualityCheck,
            OrderStatus::Packed, OrderStatus::DeliveryAssigned, OrderStatus::Dispatched,
            OrderStatus::Delivered, OrderStatus::Completed => 'badge-light-success',
            OrderStatus::Rejected, OrderStatus::Cancelled => 'badge-light-danger',
            OrderStatus::Expired => 'badge-light-secondary',
            OrderStatus::AwaitingConfirmation, OrderStatus::DeliveryFailed => 'badge-light-warning',
        };
    }

    public static function payment(PaymentStatus $status): string
    {
        return match ($status) {
            PaymentStatus::Paid => 'badge-light-success',
            PaymentStatus::Pending => 'badge-light-warning',
            PaymentStatus::Failed => 'badge-light-danger',
            PaymentStatus::RefundPending => 'badge-light-info',
            PaymentStatus::PartiallyRefunded, PaymentStatus::Refunded => 'badge-light-secondary',
        };
    }

    private function __construct() {}
}
