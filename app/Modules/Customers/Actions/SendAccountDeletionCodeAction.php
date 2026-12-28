<?php

declare(strict_types=1);

namespace Florex\Customers\Actions;

use Florex\Customers\Exceptions\AccountHasOpenOrdersException;
use Florex\Customers\Exceptions\OtpDeliveryFailedException;
use Florex\Customers\Exceptions\OtpThrottledException;
use Florex\Customers\Models\User;
use Florex\Orders\Actions\HasUnfinishedOrdersAction;

/**
 * Sends the code that confirms an account deletion, always to the account's own
 * number and never to one from the request. An account that cannot be deleted
 * yet is told so here, before a code is spent on it.
 */
class SendAccountDeletionCodeAction
{
    public function __construct(
        private readonly HasUnfinishedOrdersAction $hasUnfinishedOrders,
        private readonly SendPhoneOtpAction $sendOtp,
    ) {}

    /**
     * @return int seconds before another code may be asked for
     *
     * @throws AccountHasOpenOrdersException|OtpThrottledException|OtpDeliveryFailedException
     */
    public function handle(User $user, ?string $ip = null): int
    {
        if ($this->hasUnfinishedOrders->handle($user->id)) {
            throw AccountHasOpenOrdersException::make();
        }

        return $this->sendOtp->handle((string) $user->phone, $ip);
    }
}
