<?php

declare(strict_types=1);

namespace Florex\Customers\Actions;

use Florex\Customers\Data\SignUpDetails;
use Florex\Customers\Enums\ApprovalStatus;
use Florex\Customers\Events\CustomerApprovalChanged;
use Florex\Customers\Models\User;
use Florex\Customers\Repositories\CustomerApprovalRepository;
use Florex\Customers\Repositories\UserRepository;
use Illuminate\Support\Facades\DB;

/**
 * Name and email address only - and, while FLOREX has asked for more
 * information, the business details too. Saving then sends the account back to
 * be approved.
 *
 * The mobile number is the identity (decision D20). Changing it would mean
 * proving ownership of the new number with a code sent to it, so it is
 * deliberately not editable here.
 */
class UpdateProfileAction
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly CustomerApprovalRepository $approvals,
    ) {}

    /**
     * @param  SignUpDetails|null  $details  only while FLOREX has asked for more information
     */
    public function handle(User $user, string $name, string $email, ?SignUpDetails $details = null): User
    {
        return DB::transaction(function () use ($user, $name, $email, $details): User {
            $status = $this->approvals->lockedStatus($user);
            $answering = $details !== null && $status === ApprovalStatus::InfoRequested;

            $this->users->update($user, [
                ...($answering ? $details->toArray() : []),
                'name' => $name,
                'email' => mb_strtolower(trim($email)),
            ]);

            if ($answering) {
                $change = $this->approvals->change($user, $status, ApprovalStatus::Pending, null, null);
                event(new CustomerApprovalChanged($user, $change));
            }

            return $user->refresh();
        });
    }
}
