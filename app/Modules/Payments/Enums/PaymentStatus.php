<?php

declare(strict_types=1);

namespace Florex\Payments\Enums;

/**
 * The gateway state of a payment. A payment counts as paid only when
 * verified_at has been set server-side, never because a client said so.
 */
enum PaymentStatus: string
{
    case Created = 'created';
    case Authorized = 'authorized';
    case Captured = 'captured';
    case Failed = 'failed';
    case Refunded = 'refunded';
}
