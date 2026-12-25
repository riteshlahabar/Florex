<?php

declare(strict_types=1);

namespace Florex\Admin\Actions;

use Florex\Admin\Data\AuditEntry;
use Florex\Admin\Enums\AuditType;
use Florex\Admin\Models\AdminUser;

/**
 * What changed on an admin's account, for the change log. A new password is
 * logged as changed, never as a value.
 */
final class RecordAdminUserChangeAction
{
    private const string ACTIVE = 'Active';

    private const string OFF = 'Switched off';

    public function __construct(private readonly RecordAuditAction $record) {}

    /**
     * @param  AdminUser|null  $before  null for a new account
     * @param  AdminUser|null  $after  null for a deleted one
     * @param  int|null  $actorId  null for the signed-in admin, or a command
     */
    public function handle(?AdminUser $before, ?AdminUser $after, ?int $actorId = null): void
    {
        $person = $before ?? $after;

        if ($person === null) {
            return;
        }

        $record = "{$person->name} ({$person->email})";
        $entry = fn (string $field, ?string $old, ?string $new): AuditEntry => AuditEntry::change(
            AuditType::AdminUser, $person->id, $record, $field, $old, $new,
        );

        $entries = [
            $entry('Account', self::state($before), $after === null ? 'Deleted' : self::state($after)),
            $entry('Role', $before?->role->label(), $after?->role->label()),
        ];

        if ($before !== null && $after !== null) {
            $entries[] = $entry('Name', $before->name, $after->name);
            $entries[] = $entry('Email', $before->email, $after->email);

            if ($before->getAuthPassword() !== $after->getAuthPassword()) {
                $entries[] = AuditEntry::secret(AuditType::AdminUser, $person->id, $record, 'Password');
            }
        }

        $this->record->handle($entries, $actorId);
    }

    private static function state(?AdminUser $person): ?string
    {
        return $person === null ? null : ($person->is_active ? self::ACTIVE : self::OFF);
    }
}
