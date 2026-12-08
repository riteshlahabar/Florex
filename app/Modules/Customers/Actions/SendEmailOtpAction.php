<?php

declare(strict_types=1);

namespace Florex\Customers\Actions;

use App\Support\Mail\RuntimeMailConfig;
use Florex\Customers\Exceptions\OtpDeliveryFailedException;
use Florex\Customers\Exceptions\OtpThrottledException;
use Florex\Customers\Mail\EmailOtpMail;
use Florex\Customers\Repositories\EmailOtpRepository;
use Florex\Customers\Support\EmailAddress;
use Florex\Customers\Support\OtpPolicy;
use Illuminate\Contracts\Mail\Factory as MailFactory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Emails a one-time sign-in code to an address.
 *
 * This is one half of authentication (VerifyEmailOtpAction is the other), so
 * four things matter more than the happy path:
 *
 * - The code is stored as a hash. A dump of `email_otps` gives nobody a session.
 * - Only one code per address is ever live: issuing retires its predecessors.
 * - A cooldown per address stops the form being used to post email at someone.
 * - The answer is the same whether or not the address has an account. Saying
 *   "no account found" here would turn sign-in into an account-enumeration
 *   oracle, and a first-time customer is signed up by this same flow anyway.
 *
 * The mail is sent synchronously, not queued. A customer is sitting on the
 * verify screen waiting for it, and a queue with no worker running - the normal
 * state of a shared host - would leave them waiting forever with nothing in the
 * logs to say why.
 */
class SendEmailOtpAction
{
    public function __construct(
        private readonly EmailOtpRepository $otps,
        private readonly OtpPolicy $policy,
        private readonly RuntimeMailConfig $mailConfig,
        private readonly MailFactory $mail,
    ) {}

    /**
     * @return int seconds before another code may be asked for
     *
     * @throws OtpThrottledException
     * @throws OtpDeliveryFailedException
     */
    public function handle(string $email, ?string $ip = null): int
    {
        $email = EmailAddress::normalise($email);

        $this->guardCooldown($email);

        $code = $this->generateCode();

        $otp = DB::transaction(function () use ($email, $code, $ip) {
            $this->otps->retireOutstanding($email);

            return $this->otps->issue(
                email: $email,
                codeHash: Hash::make($code),
                expiresAt: Carbon::now()->addMinutes($this->policy->ttlMinutes()),
                ip: $ip,
            );
        });

        try {
            $this->deliver($email, $code);
        } catch (Throwable $e) {
            /*
             | The row is retired before rethrowing. Leaving it would start the
             | cooldown on a code that never arrived, so the customer would be
             | told to wait a minute before retrying something that failed on
             | FLOREX's side.
             */
            $this->otps->consume($otp);

            Log::error('A sign-in code could not be emailed.', [
                'email' => $email,
                'error' => $e->getMessage(),
            ]);

            throw OtpDeliveryFailedException::make();
        }

        return $this->policy->resendSeconds();
    }

    /**
     * @throws OtpThrottledException
     */
    private function guardCooldown(string $email): void
    {
        $latest = $this->otps->latestFor($email);

        if ($latest === null) {
            return;
        }

        $wait = $latest->cooldownRemaining($this->policy->resendSeconds());

        if ($wait > 0) {
            throw OtpThrottledException::after($wait);
        }
    }

    /**
     * Digits from a cryptographic source, one at a time.
     *
     * `random_int` rather than `rand` or `Str::random`: this is a credential,
     * and a predictable sequence here is a way into somebody's account. Each
     * digit is drawn independently so a leading zero is as likely as any other
     * digit - a code picked in a range would quietly never start with one.
     */
    private function generateCode(): string
    {
        $code = '';

        for ($i = 0; $i < $this->policy->codeLength(); $i++) {
            $code .= (string) random_int(0, 9);
        }

        return $code;
    }

    private function deliver(string $email, string $code): void
    {
        // The admin's saved credentials, and a mailer built from them.
        $this->mailConfig->apply();

        $this->mail->mailer()->to($email)->send(new EmailOtpMail(
            $this->policy->emailSubject(),
            $this->policy->emailBody($code),
        ));
    }
}
