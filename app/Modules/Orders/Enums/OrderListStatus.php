<?php

declare(strict_types=1);

namespace Florex\Orders\Enums;

/**
 * The `status` filter of the customer order list. Active is
 * OrderStatus::activeValues(); past is every other status (delivered,
 * completed, rejected, cancelled, expired).
 */
enum OrderListStatus: string
{
    case Active = 'active';
    case Past = 'past';
}
