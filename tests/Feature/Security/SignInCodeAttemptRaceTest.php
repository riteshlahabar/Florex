<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use Florex\Customers\Actions\CompleteSignInAction;
use Florex\Customers\Actions\VerifyEmailOtpAction;
use Florex\Customers\Enums\SignInMode;
use Florex\Customers\Exceptions\OtpAttemptsExceededException;
use Florex\Customers\Exceptions\OtpInvalidException;
use Florex\Customers\Models\EmailOtp;
use Florex\Customers\Repositories\EmailOtpRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\Feature\DomainTestCase;

/**
 * M2: the sign-in code attempt cap must hold under parallel requests, and a
 * code must sign in exactly once.
 *
 * Real concurrency cannot be staged in one PHP process, so the race is
 * reproduced with a stale copy of the code row - exactly what a second
 * request holds when it read the row before the first one wrote.
 */
class SignInCodeAttemptRaceTest extends DomainTestCase
{
    private const EMAIL = 'asha@example.com';

    private const CODE = '123456';

    protected function setUp(): void
    {
        parent::setUp();

        $this->setSettings(['otp.max_attempts' => '3']);
    }

    private function issue(int $attempts = 0): EmailOtp
    {
        $otp = app(EmailOtpRepository::class)->issue(self::EMAIL, Hash::make(self::CODE), Carbon::now()->addMinutes(10), null);
        $otp->forceFill(['attempts' => $attempts])->save();

        return $otp->refresh();
    }

    public function test_two_requests_racing_for_the_last_attempt_get_one_guess_between_them(): void
    {
        $this->issue(attempts: 2);

        // Both requests read the row while one attempt was left.
        $first = app(EmailOtpRepository::class)->latestFor(self::EMAIL);
        $second = app(EmailOtpRepository::class)->latestFor(self::EMAIL);

        $this->assertTrue(app(EmailOtpRepository::class)->claimAttempt($first, 3));
        $this->assertFalse(app(EmailOtpRepository::class)->claimAttempt($second, 3));
        $this->assertSame(3, EmailOtp::query()->value('attempts'));
    }

    public function test_every_try_is_counted_before_the_code_is_compared(): void
    {
        $this->issue();

        try {
            app(VerifyEmailOtpAction::class)->handle(self::EMAIL, '000000');
            $this->fail('A wrong code was accepted.');
        } catch (OtpInvalidException) {
            // expected
        }

        $this->assertSame(1, EmailOtp::query()->value('attempts'));

        // The right code on a try within the cap still works.
        $this->assertSame(self::EMAIL, app(VerifyEmailOtpAction::class)->handle(self::EMAIL, self::CODE));
        $this->assertSame(2, EmailOtp::query()->value('attempts'));
    }

    public function test_a_code_out_of_attempts_is_refused_even_when_correct(): void
    {
        $this->issue(attempts: 3);

        $this->expectException(OtpAttemptsExceededException::class);

        app(VerifyEmailOtpAction::class)->handle(self::EMAIL, self::CODE);
    }

    public function test_a_code_consumed_by_a_racing_request_cannot_be_consumed_again(): void
    {
        $this->issue();

        // Both requests passed check() before either consumed the code.
        $first = app(VerifyEmailOtpAction::class)->check(self::EMAIL, self::CODE);
        $second = app(VerifyEmailOtpAction::class)->check(self::EMAIL, self::CODE);

        app(VerifyEmailOtpAction::class)->consume($first);

        $this->expectException(OtpInvalidException::class);
        app(VerifyEmailOtpAction::class)->consume($second);
    }

    public function test_sign_in_with_a_used_code_is_refused(): void
    {
        $this->issue();

        app(CompleteSignInAction::class)->handle(self::EMAIL, self::CODE, SignInMode::Signup, 'Asha');

        $this->expectException(OtpInvalidException::class);
        app(CompleteSignInAction::class)->handle(self::EMAIL, self::CODE, SignInMode::Signup, 'Asha');
    }
}
