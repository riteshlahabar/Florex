<?php

declare(strict_types=1);

namespace Florex\Customers\Actions;

use Florex\Customers\Exceptions\OtpAttemptsExceededException;
use Florex\Customers\Exceptions\OtpExpiredException;
use Florex\Customers\Exceptions\OtpInvalidException;
use Florex\Customers\Models\EmailOtp;
use Florex\Customers\Repositories\EmailOtpRepository;
use Florex\Customers\Support\EmailAddress;
use Florex\Customers\Support\OtpPolicy;
use Illuminate\Support\Facades\Hash;

/**
 * Checks a code against the one that was emailed, and returns the address it
 * proves ownership of.
 *
 * The returned address is the only thing a caller may treat as identity. A
 * controller must never pass the address straight from the request body into
 * FindOrCreateUserAction - that would be a sign-in as anyone, for anyone.
 *
 * Three refusals, deliberately distinct, because the customer's next move
 * differs: wrong code (read it again), expired (ask for a new one), out of
 * attempts (that code is dead). What is NOT distinguished is "no code was ever
 * sent to this address" - that answers a question nobody signing in should be
 * able to ask.
 */
class VerifyEmailOtpAction
{
    public function __construct(
        private readonly EmailOtpRepository $otps,
        private readonly OtpPolicy $policy,
    ) {}

    /**
     * @return string the verified email address
     *
     * @throws OtpInvalidException|OtpExpiredException|OtpAttemptsExceededException
     */
    public function handle(string $email, string $code): string
    {
        $otp = $this->check($email, $code);

        // Single use. The next verify with the same code finds it consumed.
        $this->consume($otp);

        return $otp->email;
    }

    /**
     * Checks the code without using it up, for a caller that must do more
     * before the sign-in counts (see CompleteSignInAction). Every refusal and
     * the attempt count work exactly as in handle(); the caller must consume()
     * the returned code once it has succeeded.
     *
     * @throws OtpInvalidException|OtpExpiredException|OtpAttemptsExceededException
     */
    public function check(string $email, string $code): EmailOtp
    {
        $email = EmailAddress::normalise($email);
        $otp = $this->otps->latestFor($email);

        if ($otp === null || $otp->isConsumed()) {
            throw OtpInvalidException::make();
        }

        if ($otp->isExpired()) {
            throw OtpExpiredException::make();
        }

        $maxAttempts = $this->policy->maxAttempts();

        /*
         | The attempt is claimed BEFORE the code is compared, in one
         | conditional UPDATE. Parallel requests on the last attempt cannot all
         | read "one left" and all guess: only one claim changes a row. A
         | correct code on try N (N <= max) still works, exactly as before.
         */
        if (! $this->otps->claimAttempt($otp, $maxAttempts)) {
            throw $otp->fresh()?->isConsumed() === true
                ? OtpInvalidException::make()
                : OtpAttemptsExceededException::make();
        }

        /*
         | Hash::check is a constant-time comparison, so a wrong code cannot be
         | narrowed down by how long the answer took.
         */
        if (! Hash::check($code, $otp->code_hash)) {
            // Say which it was: a customer on their last try deserves to know
            // the code is finished rather than typing it a fourth time.
            throw $otp->fresh()?->hasAttemptsLeft($maxAttempts) === false
                ? OtpAttemptsExceededException::make()
                : OtpInvalidException::make();
        }

        return $otp;
    }

    /**
     * Uses the code up. Conditional on it still being live, so of two requests
     * racing with the same correct code only one signs in.
     *
     * @throws OtpInvalidException when another request consumed it first
     */
    public function consume(EmailOtp $otp): void
    {
        if (! $this->otps->consume($otp)) {
            throw OtpInvalidException::make();
        }
    }
}
