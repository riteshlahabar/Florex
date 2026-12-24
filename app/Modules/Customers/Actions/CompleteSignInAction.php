<?php

declare(strict_types=1);

namespace Florex\Customers\Actions;

use Florex\Customers\Data\SignUpDetails;
use Florex\Customers\Exceptions\AccountNotFoundException;
use Florex\Customers\Exceptions\CustomerDisabledException;
use Florex\Customers\Exceptions\EmailInUseException;
use Florex\Customers\Exceptions\OtpAttemptsExceededException;
use Florex\Customers\Exceptions\OtpExpiredException;
use Florex\Customers\Exceptions\OtpInvalidException;
use Florex\Customers\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Turns a verified code into the customer to sign in, for login or sign-up.
 * Web and API both finish sign-in here, so the two cannot disagree.
 *
 * - **Login** needs an account. With none, AccountNotFoundException - thrown
 *   only after the code was checked, so it tells nothing to someone who does
 *   not own the number.
 * - **Sign-up** creates the account from the details, or signs in a number that
 *   already has one (its record is kept).
 *
 * The code is used up only once a customer comes back. A login that found no
 * account leaves it live, so the same code completes the sign-up a moment
 * later instead of making the customer wait out the resend cooldown.
 */
class CompleteSignInAction
{
    public function __construct(
        private readonly VerifyPhoneOtpAction $verifyOtp,
        private readonly FindOrCreateUserAction $findOrCreateUser,
    ) {}

    /**
     * @param  string  $phone  only used to find the code; the identity is the
     *                         number the code was issued against
     * @param  SignUpDetails|null  $details  null for a login
     *
     * @throws OtpInvalidException|OtpExpiredException|OtpAttemptsExceededException
     * @throws AccountNotFoundException|CustomerDisabledException|EmailInUseException
     */
    public function handle(string $phone, string $code, ?SignUpDetails $details = null): User
    {
        $otp = $this->verifyOtp->check($phone, $code);

        /*
         | Consumed first, inside one transaction with the sign-in: of two
         | requests racing with the same code, the loser's conditional update
         | changes no row and it is refused before any account is touched. A
         | refusal below (no account, a disabled customer, a taken email) rolls
         | the consumption back.
         */
        return DB::transaction(function () use ($otp, $details): User {
            $this->verifyOtp->consume($otp);

            return $this->findOrCreateUser->handle($otp->phone, $details);
        });
    }
}
