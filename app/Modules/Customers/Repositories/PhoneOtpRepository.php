<?php

declare(strict_types=1);

namespace Florex\Customers\Repositories;

use Florex\Customers\Models\PhoneOtp;
use Illuminate\Support\Carbon;

/**
 * Queries over the sign-in codes.
 *
 * Only ever the newest row for one number: a resend consumes whatever came
 * before it, so "the newest row" and "the code that is live" are the same
 * thing - and that keeps verification from having to pick between candidates.
 */
class PhoneOtpRepository
{
    public function latestFor(string $phone): ?PhoneOtp
    {
        return PhoneOtp::query()
            ->where('phone', $phone)
            ->orderByDesc('id')
            ->first();
    }

    public function issue(string $phone, string $codeHash, Carbon $expiresAt, ?string $ip): PhoneOtp
    {
        return PhoneOtp::query()->create([
            'phone' => $phone,
            'code_hash' => $codeHash,
            'expires_at' => $expiresAt,
            'ip' => $ip,
        ]);
    }

    /**
     * Retires every live code for a number.
     *
     * Called before a new one is issued, so the code in the older message stops
     * working the moment a customer asks for another - two valid codes for one
     * address is two chances for whoever is reading over their shoulder.
     */
    public function retireOutstanding(string $phone): void
    {
        PhoneOtp::query()
            ->where('phone', $phone)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => Carbon::now()]);
    }

    /**
     * Forgets a code that never reached the customer, so it starts no cooldown.
     */
    public function discard(PhoneOtp $otp): void
    {
        $otp->delete();
    }

    /**
     * Takes one attempt on a live code, atomically.
     *
     * A single conditional UPDATE: of N verify requests racing for the last
     * attempt, exactly one sees a changed row. A read-then-increment would let
     * all N past the cap and turn it into N guesses. Returns false when the
     * code is out of attempts or already used.
     */
    public function claimAttempt(PhoneOtp $otp, int $maxAttempts): bool
    {
        $claimed = PhoneOtp::query()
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
    public function consume(PhoneOtp $otp): bool
    {
        $consumed = PhoneOtp::query()
            ->whereKey($otp->getKey())
            ->whereNull('consumed_at')
            ->update(['consumed_at' => Carbon::now()]);

        return $consumed === 1;
    }

    /**
     * Forgets every code sent to a number, with the IP that asked for it.
     */
    public function deleteAllFor(string $phone): void
    {
        PhoneOtp::query()->where('phone', $phone)->delete();
    }
}
