<?php

declare(strict_types=1);

namespace Florex\Customers\Actions;

use Florex\Admin\Actions\RecordAuditAction;
use Florex\Customers\Enums\ApprovalStatus;
use Florex\Customers\Events\CustomerApprovalChanged;
use Florex\Customers\Exceptions\AccountDeletedException;
use Florex\Customers\Exceptions\IllegalApprovalChangeException;
use Florex\Customers\Models\User;
use Florex\Customers\Repositories\CustomerApprovalRepository;
use Florex\Customers\Repositories\UserRepository;
use Florex\Customers\Support\CustomerAudit;
use Illuminate\Support\Facades\DB;

/**
 * Approve, reject, ask for information, suspend or reactivate a customer. Every
 * change is kept with who made it, here and in the change log, and the customer
 * is told.
 *
 * Suspending signs them out everywhere. They may sign in again to read why,
 * but prices and ordering stay closed until they are reactivated.
 */
class ChangeCustomerApprovalAction
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly CustomerApprovalRepository $approvals,
        private readonly EndCustomerSessionsAction $endSessions,
        private readonly RecordAuditAction $record,
    ) {}

    /**
     * @throws IllegalApprovalChangeException|AccountDeletedException
     */
    public function handle(User $user, ApprovalStatus $to, ?string $note, int $adminUserId): void
    {
        DB::transaction(function () use ($user, $to, $note, $adminUserId): void {
            $locked = $this->users->lockForUpdate($user->id);

            if ($locked->isDeleted()) {
                throw AccountDeletedException::make();
            }

            $from = $locked->approval_status;

            if (! array_key_exists($to->value, $from->staffChoices())) {
                throw IllegalApprovalChangeException::from($from);
            }

            $change = $this->approvals->change($user, $from, $to, $note, $adminUserId);
            $this->record->handle([CustomerAudit::approval($user, $from, $to)], $adminUserId);

            if ($to === ApprovalStatus::Suspended) {
                $this->endSessions->handle($user);
            }

            event(new CustomerApprovalChanged($user, $change));
        });
    }
}
