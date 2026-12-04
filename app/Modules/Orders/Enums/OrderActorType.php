<?php

declare(strict_types=1);

namespace Florex\Orders\Enums;

/**
 * Who made a status change.
 *
 * `order_status_history.changed_by` holds an id that may belong to either a
 * customer (`users`) or a member of staff (`admin_users`) - a customer cancels
 * their own order, an admin confirms it. Without this column the two id spaces
 * overlap, and admin #7 confirming an order would read back as customer #7
 * having done it. That would be wrong silently, in the audit trail, which is
 * the worst place for it.
 *
 * `System` is for transitions nobody triggered by hand - a payment webhook, a
 * scheduled job.
 */
enum OrderActorType: string
{
    case Customer = 'customer';
    case Admin = 'admin';
    case System = 'system';
}
