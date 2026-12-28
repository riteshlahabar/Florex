<?php

declare(strict_types=1);

namespace Florex\Customers\Actions;

use Florex\Cart\Actions\EraseCustomerCartAction;
use Florex\Catalog\Actions\EraseCustomerContributionsAction;
use Florex\Content\Actions\EraseContactMessagesAction;
use Florex\Customers\Enums\CustomerType;
use Florex\Customers\Models\User;
use Florex\Customers\Repositories\AddressRepository;
use Florex\Customers\Repositories\CustomerApprovalRepository;
use Florex\Customers\Repositories\DeviceTokenRepository;
use Florex\Customers\Repositories\PhoneOtpRepository;
use Florex\Customers\Repositories\UserRepository;
use Florex\Notifications\Actions\EraseCustomerNotificationsAction;
use Florex\Orders\Actions\EraseOrderContactDetailsAction;
use Florex\Orders\Actions\HasPaidOrdersAction;
use Florex\Payments\Actions\ErasePayerDetailsAction;

/**
 * Removes a customer's personal details everywhere. Every module clears its own
 * tables. Call it only inside DeleteAccountAction's transaction.
 *
 * Contact messages are matched by the verified mobile number only: an email
 * address on an account is never proved, so matching on it would let somebody
 * erase another person's messages.
 */
class EraseCustomerDataAction
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly AddressRepository $addresses,
        private readonly DeviceTokenRepository $devices,
        private readonly PhoneOtpRepository $otps,
        private readonly CustomerApprovalRepository $approvals,
        private readonly RemoveCustomerAvatarAction $removeAvatar,
        private readonly HasPaidOrdersAction $hasPaidOrders,
        private readonly EraseOrderContactDetailsAction $eraseOrders,
        private readonly ErasePayerDetailsAction $erasePayers,
        private readonly EraseCustomerCartAction $eraseCart,
        private readonly EraseCustomerContributionsAction $eraseContributions,
        private readonly EraseCustomerNotificationsAction $eraseNotifications,
        private readonly EraseContactMessagesAction $eraseMessages,
    ) {}

    public function handle(User $user): void
    {
        $phone = (string) $user->phone;

        $this->removeAvatar->handle($user);
        $this->addresses->deleteAllForUser($user->id);
        $this->devices->deleteAllForUser($user->id);
        $this->approvals->closeForDeletion($user);

        $this->eraseCart->handle($user->id);
        $this->eraseContributions->handle($user->id);
        $this->eraseNotifications->handle($user->id);
        $this->eraseOrders->handle($user->id);
        $this->erasePayers->handle($user->id);

        if ($phone !== '') {
            $this->eraseMessages->handle($phone);
            $this->otps->deleteAllFor($phone);
        }

        // A GST invoice names the business it was made out to, so the name and
        // GSTIN of a business that has paid for an order are kept with it.
        $keepBusiness = $user->customer_type === CustomerType::Business && $this->hasPaidOrders->handle($user->id);

        $this->users->anonymise($user, $keepBusiness);
    }
}
