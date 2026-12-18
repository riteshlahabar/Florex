<?php

declare(strict_types=1);

namespace Florex\Customers\Repositories;

use Florex\Customers\Models\EmailOtp;
use Illuminate\Support\Carbon;

/**
 * Queries over the emailed sign-in codes.
 *
 * Only ever the newest row for one address: a resend consumes whatever came
 * before it, so "the newest row" and "the code that is live" are the same
 * thing - and that keeps verification from having to pick between candidates.
 */
class EmailOtpRepository
{
    public function latestFor(string $email): ?EmailOtp
    {
        return EmailOtp::query()
            ->where('email', $email)
            ->orderByDesc('id')
            ->first();
    }

    public function issue(string $email, string $codeHash, Carbon $expiresAt, ?string $ip): EmailOtp
    {
        return EmailOtp::query()->create([
            'email' => $email,
            'code_hash' => $codeHash,
            'expires_at' => $expiresAt,
            'ip' => $ip,
        ]);
    }

    /**
     * Retires every live code for an address.
     *
     * Called before a new one is issued, so the code in the older email stops
     * working the moment a customer asks for another - two valid codes for one
     * address is two chances for whoever is reading over their shoulder.
     */
    public function retireOutstanding(string $email): void
    {
        EmailOtp::query()
            ->where('email', $email)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => Carbon::now()]);
    }

    /**
     * Takes one attempt on a live code, atomically.
     *
     * A single conditional UPDATE: of N verify requests racing for the last
     * attempt, exactly one sees a changed row. A read-then-increment would let
     * all N past the cap and turn it into N guesses. Returns false when the
     * code is out of attempts or already used.
     */
    public function claimAttempt(EmailOtp $otp, int $maxAttempts): bool
    {
        $claimed = EmailOtp::query()
            ->whereKey($otp->getKey())
            ->whereNull('consumed_at')
            ->where('attempts', '<', $maxAttempts)
            ->increment('attempts');

        return $claimed === 1;
    }

    /**
     * Uses the code up. Only one caller can win: the update is conditional on
     * the code still being live, and false means someone else got there first.
     */
    public function consume(EmailOtp $otp): bool
    {
        $consumed = EmailOtp::query()
            ->whereKey($otp->getKey())
            ->whereNull('consumed_at')
            ->update(['consumed_at' => Carbon::now()]);

        return $consumed === 1;
    }
}
