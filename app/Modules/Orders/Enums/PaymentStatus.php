<?php

declare(strict_types=1);

namespace Florex\Orders\Enums;

/**
 * The payment state as the order sees it, independent of OrderStatus. The
 * authoritative gateway state lives on the payments and refunds rows in the
 * Payments module.
 *
 * Refunded and PartiallyRefunded are set only once a refund is processed;
 * until then a refund that was asked for reads RefundPending.
 */
enum PaymentStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Failed = 'failed';
    case RefundPending = 'refund_pending';
    case PartiallyRefunded = 'partially_refunded';
    case Refunded = 'refunded';

    /**
     * Staff-facing wording for the admin panel. Customer-facing copy stays in
     * settings like the order status labels.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Payment pending',
            self::Paid => 'Paid',
            self::Failed => 'Payment failed',
            self::RefundPending => 'Refund pending',
            self::PartiallyRefunded => 'Partially refunded',
            self::Refunded => 'Refunded',
        };
    }

    /**
     * Money that was taken and not given back - what counts as a sale.
     *
     * @return array<int, self>
     */
    public static function revenueStatuses(): array
    {
        return [self::Paid];
    }
}
