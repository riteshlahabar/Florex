<?php

declare(strict_types=1);

namespace Florex\Customers\Actions;

use Florex\Admin\Actions\RecordAuditAction;
use Florex\Customers\Exceptions\AccountHasOpenOrdersException;
use Florex\Customers\Exceptions\OtpAttemptsExceededException;
use Florex\Customers\Exceptions\OtpExpiredException;
use Florex\Customers\Exceptions\OtpInvalidException;
use Florex\Customers\Models\User;
use Florex\Customers\Repositories\UserRepository;
use Florex\Customers\Support\CustomerAudit;
use Florex\Orders\Actions\HasUnfinishedOrdersAction;
use Illuminate\Support\Facades\DB;

/**
 * A customer deletes their own account, proving it with a fresh WhatsApp code:
 * an unlocked phone or a stolen token is not enough.
 *
 * Refused while an order is open or a refund is owed. Everything below happens
 * together or not at all. See decision D-27a for what goes and what stays.
 */
class DeleteAccountAction
{
    public function __construct(
        private readonly VerifyPhoneOtpAction $verifyOtp,
        private readonly HasUnfinishedOrdersAction $hasUnfinishedOrders,
        private readonly UserRepository $users,
        private readonly EraseCustomerDataAction $erase,
        private readonly EndCustomerSessionsAction $endSessions,
        private readonly RecordAuditAction $record,
    ) {}

    /**
     * @throws OtpInvalidException|OtpExpiredException|OtpAttemptsExceededException
     * @throws AccountHasOpenOrdersException
     */
    public function handle(User $user, string $code): void
    {
        $otp = $this->verifyOtp->check((string) $user->phone, $code);

        DB::transaction(function () use ($user, $otp): void {
            /*
             | Locked before the orders are looked at. An order being placed holds
             | a share of this row through its foreign key, so it is either
             | visible to the check below or waits until the account is gone, and is
             | then refused (OrderRepository::create).
             */
            $locked = $this->users->lockForUpdate($user->id);

            $this->verifyOtp->consume($otp);

            if ($this->hasUnfinishedOrders->handle($locked->id)) {
                throw AccountHasOpenOrdersException::make();
            }

            $this->record->handle([CustomerAudit::deleted($locked)]);
            $this->endSessions->handle($locked);
            $this->erase->handle($locked);
        });
    }
}
