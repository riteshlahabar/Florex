<?php

declare(strict_types=1);

namespace Florex\Orders\Enums;

/**
 * The payment state as the order sees it. The authoritative gateway state lives
 * on the payments row in the Payments module.
 */
enum PaymentStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Failed = 'failed';
    case Refunded = 'refunded';
}
