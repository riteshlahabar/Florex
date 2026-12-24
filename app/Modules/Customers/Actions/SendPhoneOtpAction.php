<?php

declare(strict_types=1);

namespace Florex\Customers\Actions;

use Florex\Customers\Exceptions\OtpDeliveryFailedException;
use Florex\Customers\Exceptions\OtpThrottledException;
use Florex\Customers\Repositories\PhoneOtpRepository;
use Florex\Customers\Support\MobileNumber;
use Florex\Customers\Support\OtpPolicy;
use Florex\Customers\Support\SignInCodeFactory;
use Florex\Notifications\Contracts\WhatsAppSender;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Sends a one-time sign-in code to a mobile number on WhatsApp.
 *
 * This is one half of authentication (VerifyPhoneOtpAction is the other), so
 * four things matter more than the happy path:
 *
 * - The code is stored as a hash. A dump of `phone_otps` gives nobody a session.
 * - Only one code per number is ever live: issuing retires its predecessors.
 * - A cooldown per number stops the form being used to message someone else.
 * - The answer is the same whether or not the number has an account. Saying
 *   "no account found" here would turn sign-in into an account-enumeration
 *   oracle, and a first-time customer is signed up by this same flow anyway.
 *
 * The message is sent at once, not queued: a customer is sitting on the code
 * screen waiting for it, and a queue with no worker running would leave them
 * waiting forever with nothing in the logs to say why.
 */
class SendPhoneOtpAction
{
    public function __construct(
        private readonly PhoneOtpRepository $otps,
        private readonly OtpPolicy $policy,
        private readonly SignInCodeFactory $codes,
        private readonly WhatsAppSender $whatsapp,
    ) {}

    /**
     * @return int seconds before another code may be asked for
     *
     * @throws OtpThrottledException
     * @throws OtpDeliveryFailedException
     */
    public function handle(string $phone, ?string $ip = null): int
    {
        $phone = MobileNumber::normalise($phone);

        $this->guardCooldown($phone);

        $pinned = $this->codes->pinned();
        $code = $pinned ?? $this->codes->make();

        $otp = DB::transaction(function () use ($phone, $code, $ip) {
            $this->otps->retireOutstanding($phone);

            return $this->otps->issue(
                phone: $phone,
                codeHash: Hash::make($code),
                expiresAt: Carbon::now()->addMinutes($this->policy->ttlMinutes()),
                ip: $ip,
            );
        });

        /*
         | A pinned code is already known to the tester and WhatsApp may not
         | be set up yet, so nothing is sent: a missing service cannot block
         | sign-in.
         */
        if ($pinned !== null) {
            return $this->policy->resendSeconds();
        }

        try {
            $this->whatsapp->send($phone, $this->policy->message($code));
        } catch (Throwable $e) {
            /*
             | The row is removed before rethrowing. Leaving it would start the
             | cooldown on a code that never arrived, so the customer would be
             | told to wait a minute before retrying something that failed on
             | FLOREX's side.
             */
            $this->otps->discard($otp);

            Log::error('A sign-in code could not be sent on WhatsApp.', [
                'phone' => '...'.substr($phone, -4),
                'error' => $e->getMessage(),
            ]);

            throw OtpDeliveryFailedException::make();
        }

        return $this->policy->resendSeconds();
    }

    /**
     * @throws OtpThrottledException
     */
    private function guardCooldown(string $phone): void
    {
        $latest = $this->otps->latestFor($phone);

        if ($latest === null) {
            return;
        }

        $wait = $latest->cooldownRemaining($this->policy->resendSeconds());

        if ($wait > 0) {
            throw OtpThrottledException::after($wait);
        }
    }
}
