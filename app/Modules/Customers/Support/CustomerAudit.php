<?php

declare(strict_types=1);

namespace Florex\Customers\Support;

use Florex\Admin\Data\AuditEntry;
use Florex\Admin\Enums\AuditType;
use Florex\Customers\Enums\ApprovalStatus;
use Florex\Customers\Models\User;

/**
 * A customer in the change log: a number, never a name, mobile, email or the
 * message staff wrote.
 */
final class CustomerAudit
{
    public static function approval(User $user, ApprovalStatus $from, ApprovalStatus $to): AuditEntry
    {
        return self::entry($user, 'Approval', $from->label(), $to->label());
    }

    public static function account(User $user, bool $wasActive, bool $active): AuditEntry
    {
        return self::entry($user, 'Account', self::state($wasActive), self::state($active));
    }

    /** Deleted by the customer, never by staff. */
    public static function deleted(User $user): AuditEntry
    {
        return self::entry($user, 'Account', self::state($user->is_active), 'Deleted by the customer');
    }

    private static function entry(User $user, string $field, string $old, string $new): AuditEntry
    {
        return AuditEntry::change(AuditType::Customer, $user->id, "Customer {$user->id}", $field, $old, $new);
    }

    private static function state(bool $active): string
    {
        return $active ? 'Active' : 'Disabled';
    }

    private function __construct() {}
}
