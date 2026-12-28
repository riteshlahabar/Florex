<?php

declare(strict_types=1);

namespace Florex\Customers\Repositories;

use Florex\Customers\Enums\ApprovalStatus;
use Florex\Customers\Models\CustomerApproval;
use Florex\Customers\Models\User;

/**
 * The only writer of `users.approval_status`, which is not mass assignable: no
 * sign-up or profile form may approve its own account.
 */
class CustomerApprovalRepository
{
    /**
     * Read under a row lock, so two members of staff cannot both decide.
     */
    public function lockedStatus(User $user): ApprovalStatus
    {
        return User::query()->lockForUpdate()->findOrFail($user->getKey())->approval_status;
    }

    public function change(User $user, ApprovalStatus $from, ApprovalStatus $to, ?string $note, ?int $adminUserId): CustomerApproval
    {
        $user->forceFill(['approval_status' => $to, 'approval_note' => $note])->save();

        return CustomerApproval::query()->create([
            'user_id' => $user->getKey(),
            'admin_user_id' => $adminUserId,
            'from_status' => $from,
            'to_status' => $to,
            'note' => $note,
        ]);
    }

    /**
     * Asked of the database each time, so a suspension takes effect at once
     * whatever copy of the customer a request already holds.
     */
    public function isApproved(int $userId): bool
    {
        return User::query()
            ->whereKey($userId)
            ->where('is_active', true)
            ->where('approval_status', ApprovalStatus::Approved)
            ->exists();
    }

    /**
     * For an account being deleted. What was written goes, who decided what and
     * when stays. Suspended, so it is neither waiting for staff nor approved.
     */
    public function closeForDeletion(User $user): void
    {
        CustomerApproval::query()->where('user_id', $user->getKey())->toBase()->update(['note' => null]);

        $user->forceFill(['approval_status' => ApprovalStatus::Suspended, 'approval_note' => null])->save();
    }
}
