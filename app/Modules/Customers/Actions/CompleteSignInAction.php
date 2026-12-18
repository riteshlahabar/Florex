<?php

declare(strict_types=1);

namespace Florex\Customers\Actions;

use Florex\Customers\Enums\SignInMode;
use Florex\Customers\Exceptions\AccountNotFoundException;
use Florex\Customers\Exceptions\CustomerDisabledException;
use Florex\Customers\Exceptions\OtpAttemptsExceededException;
use Florex\Customers\Exceptions\OtpExpiredException;
use Florex\Customers\Exceptions\OtpInvalidException;
use Florex\Customers\Models\User;
use Florex\Customers\Repositories\UserRepository;
use Illuminate\Support\Facades\DB;

/**
 * Turns a verified code into the customer to sign in, for login or sign-up.
 * Web and API both finish sign-in here, so the two cannot disagree.
 *
 * - **Login** needs an account. With none, AccountNotFoundException - thrown
 *   only after the code was checked, so it tells nothing to someone who does
 *   not own the mailbox.
 * - **Sign-up** creates the account from the name, or signs in an address that
 *   already has one (its name is kept).
 *
 * The code is used up only once a customer comes back. A login that found no
 * account leaves it live, so the same code completes the sign-up a moment
 * later instead of making the customer wait out the resend cooldown.
 */
class CompleteSignInAction
{
    public function __construct(
        private readonly VerifyEmailOtpAction $verifyOtp,
        private readonly FindOrCreateUserAction $findOrCreateUser,
        private readonly UserRepository $users,
    ) {}

    /**
     * @param  string  $email  only used to find the code; the identity is the
     *                         address the code was issued against
     *
     * @throws OtpInvalidException|OtpExpiredException|OtpAttemptsExceededException
     * @throws AccountNotFoundException|CustomerDisabledException
     */
    public function handle(string $email, string $code, SignInMode $mode, ?string $name = null): User
    {
        $otp = $this->verifyOtp->check($email, $code);

        if ($mode === SignInMode::Login && $this->users->findByEmail($otp->email) === null) {
            throw AccountNotFoundException::make();
        }

        /*
         | Consumed first, inside one transaction with the sign-in: of two
         | requests racing with the same code, the loser's conditional update
         | changes no row and it is refused before any account is touched. A
         | refusal below (a disabled customer) rolls the consumption back.
         */
        return DB::transaction(function () use ($otp, $mode, $name): User {
            $this->verifyOtp->consume($otp);

            return $this->findOrCreateUser->handle($otp->email, $mode === SignInMode::Signup ? $name : null);
        });
    }
}
