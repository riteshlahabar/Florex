<?php

declare(strict_types=1);

namespace Florex\Admin\Actions;

use Florex\Admin\Data\AuditEntry;
use Florex\Admin\Repositories\AuditLogRepository;
use Illuminate\Support\Facades\Auth;

/**
 * Writes changes staff made to the change log.
 *
 * Called by the Action that makes the change, inside its transaction, so the two
 * are saved or lost together. Entries whose old and new values are the same are
 * dropped, and nothing is queried when none is left. Pass everything one Action
 * changed in one call: it is one insert.
 */
class RecordAuditAction
{
    public function __construct(private readonly AuditLogRepository $log) {}

    /**
     * @param  array<int, AuditEntry>  $entries
     * @param  int|null  $adminUserId  who did it; the signed-in admin when not given, nobody in a command
     */
    public function handle(array $entries, ?int $adminUserId = null): void
    {
        $changes = array_values(array_filter($entries, fn (AuditEntry $entry): bool => $entry->isChange()));

        if ($changes === []) {
            return;
        }

        $signedIn = Auth::guard('admin')->id();

        $this->log->add($changes, $adminUserId ?? ($signedIn === null ? null : (int) $signedIn));
    }
}
