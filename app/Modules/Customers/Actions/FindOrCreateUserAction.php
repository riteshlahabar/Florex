<?php

declare(strict_types=1);

namespace Florex\Customers\Actions;

use Florex\Customers\Data\SignUpDetails;
use Florex\Customers\Events\CustomerRegistered;
use Florex\Customers\Exceptions\AccountNotFoundException;
use Florex\Customers\Exceptions\CustomerDisabledException;
use Florex\Customers\Exceptions\EmailInUseException;
use Florex\Customers\Models\User;
use Florex\Customers\Repositories\UserRepository;
use Florex\Customers\Support\MobileNumber;
use Illuminate\Support\Facades\DB;

/**
 * The customer behind a verified mobile number, created if FLOREX has not seen
 * it before. A new one waits for approval (`approval_status`). Used by CompleteSignInAction (decision D20).
 *
 * The number must be the one VerifyPhoneOtpAction returned, never a field from
 * the request body - a number nobody proved they own is a sign-in as anyone.
 */
class FindOrCreateUserAction
{
    public function __construct(private readonly UserRepository $users) {}

    /**
     * @param  string  $phone  a number a verified code proved ownership of
     * @param  SignUpDetails|null  $details  needed only for a new customer; a
     *                                       returning one keeps their own record
     *
     * @throws AccountNotFoundException|CustomerDisabledException|EmailInUseException
     */
    public function handle(string $phone, ?SignUpDetails $details = null): User
    {
        $phone = MobileNumber::normalise($phone);

        return DB::transaction(function () use ($phone, $details): User {
            $user = $this->users->findByPhone($phone);

            if ($user === null) {
                if ($details === null) {
                    throw AccountNotFoundException::make();
                }

                if ($this->users->emailExists($details->email)) {
                    throw EmailInUseException::make();
                }

                $customer = $this->users->create([
                    ...$details->toArray(),
                    'phone' => $phone,
                    'last_login_at' => now(),
                ]);

                event(new CustomerRegistered($customer));

                return $customer;
            }

            if (! $user->is_active) {
                throw CustomerDisabledException::make();
            }

            $this->users->update($user, ['last_login_at' => now()]);

            return $user->refresh();
        });
    }
}
