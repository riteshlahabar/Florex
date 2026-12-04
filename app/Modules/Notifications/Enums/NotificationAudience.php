<?php

declare(strict_types=1);

namespace Florex\Notifications\Enums;

/**
 * Who an event is for. It decides how the recipient is resolved: a customer is
 * a User row, an operator is an admin-configured email address.
 */
enum NotificationAudience: string
{
    case Customer = 'customer';
    case Admin = 'admin';
}
