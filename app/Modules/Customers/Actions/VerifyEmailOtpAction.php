<?php

declare(strict_types=1);

namespace Florex\Customers\Actions;

use Florex\Customers\Exceptions\OtpAttemptsExceededException;
use Florex\Customers\Exceptions\OtpExpiredException;
use Florex\Customers\Exceptions\OtpInvalidException;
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
        $email = EmailAddress::normalise($email);
        $otp = $this->otps->latestFor($email);

        if ($otp === null || $otp->isConsumed()) {
            throw OtpInvalidException::make();
        }

        if ($otp->isExpired()) {
            throw OtpExpiredException::make();
        }

        $maxAttempts = $this->policy->maxAttempts();

        if (! $otp->hasAttemptsLeft($maxAttempts)) {
            throw OtpAttemptsExceededException::make();
        }

        /*
         | Hash::check is a constant-time comparison, so a wrong code cannot be
         | narrowed down by how long the answer took.
         */
        if (! Hash::check($code, $otp->code_hash)) {
            $this->otps->recordFailedAttempt($otp);

            // Say which it was: a customer on their last try deserves to know
            // the code is finished rather than typing it a fourth time.
            throw $otp->fresh()?->hasAttemptsLeft($maxAttempts) === false
                ? OtpAttemptsExceededException::make()
                : OtpInvalidException::make();
        }

        // Single use. The next verify with the same code finds it consumed.
        $this->otps->consume($otp);

        return $email;
    }
}
