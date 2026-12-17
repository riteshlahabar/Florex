<?php

declare(strict_types=1);

namespace Florex\Customers\Support;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Log;

/**
 * Makes the sign-in code a customer is emailed.
 *
 * Normally that is digits from a cryptographic source. While real email is not
 * set up yet, a fixed code may be pinned instead (`AUTH_TEST_SIGN_IN_CODE=123456`)
 * so web and app can be signed in to without any mail being sent.
 *
 * - The pin works in every environment except `testing`, a server included.
 *   It is a key to every account - whoever knows it signs in as any address -
 *   so it MUST be blanked before real customers use the shop. A warning is
 *   logged each time it is used outside `local`.
 * - The automated suite runs in `testing` and always gets real random codes:
 *   a pinned one would make "the previous code stopped working" untestable,
 *   because every code would be the same string.
 * - It is **not** a verification bypass. The pinned code is hashed, stored and
 *   checked by the same path as a random one, so the attempt cap, the expiry,
 *   the cooldown and single use all still apply.
 *
 * A pin that is not exactly `otp.code_length` digits is ignored rather than
 * trusted, because the verify screen reads its field length from that setting
 * and would refuse the pin anyway.
 */
final class SignInCodeFactory
{
    public const CONFIG_KEY = 'auth.test_sign_in_code';

    private const UNPINNABLE_ENVIRONMENT = 'testing';

    /** The only environments a fixed code (e.g. 123456) may be used in. */
    private const PINNABLE_ENVIRONMENTS = ['local', 'development', 'dev', 'staging'];

    public function __construct(
        private readonly OtpPolicy $policy,
        private readonly Application $app,
    ) {}

    public function make(): string
    {
        return $this->pinned() ?? $this->random();
    }

    /**
     * The pinned test code, or null when there is none this environment may use.
     */
    public function pinned(): ?string
    {
        if ($this->app->environment(self::UNPINNABLE_ENVIRONMENT)) {
            return null;
        }

        $pinned = config(self::CONFIG_KEY);
        $pinned = is_string($pinned) ? trim($pinned) : '';

        if ($pinned === '') {
            return null;
        }

        $length = $this->policy->codeLength();

        if (! ctype_digit($pinned) || strlen($pinned) !== $length) {
            Log::warning('A pinned sign-in code was ignored: it must be exactly '.$length.' digits.', [
                'setting' => OtpPolicy::CODE_LENGTH,
            ]);

            return null;
        }

        // Never in production: a fixed code there is a password everyone knows.
        if (! $this->app->environment(self::PINNABLE_ENVIRONMENTS)) {
            Log::error('AUTH_TEST_SIGN_IN_CODE is set outside development and was ignored. Real codes are being sent.');

            return null;
        }

        return $pinned;
    }

    /**
     * Digits from a cryptographic source, one at a time.
     *
     * `random_int` rather than `rand` or `Str::random`: this is a credential,
     * and a predictable sequence here is a way into somebody's account. Each
     * digit is drawn independently so a leading zero is as likely as any other
     * digit - a code picked in a range would quietly never start with one.
     */
    private function random(): string
    {
        $code = '';

        for ($i = 0; $i < $this->policy->codeLength(); $i++) {
            $code .= (string) random_int(0, 9);
        }

        return $code;
    }
}
