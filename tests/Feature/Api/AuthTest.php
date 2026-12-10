<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use Florex\Customers\Database\Seeders\OtpSettingsSeeder;
use Florex\Customers\Mail\EmailOtpMail;
use Florex\Customers\Models\EmailOtp;
use Florex\Customers\Models\User;
use Illuminate\Support\Facades\Mail;
use Tests\Support\InteractsWithEmailedOtp;

/**
 * POST /auth/otp/send, POST /auth/otp/verify and the token lifecycle.
 *
 * The tests that matter most here are the ones proving what a code cannot do:
 * be read out of the database, be used twice, be guessed indefinitely, or be
 * replayed against another address. FLOREX issues these codes itself, so there
 * is no provider to blame if one of those stops holding.
 */
class AuthTest extends ApiTestCase
{
    use InteractsWithEmailedOtp;

    protected function setUp(): void
    {
        parent::setUp();

        // The code's length, lifetime, cooldown and attempt cap are settings.
        $this->seed(OtpSettingsSeeder::class);

        Mail::fake();
    }

    public function test_sending_a_code_answers_with_the_window_the_client_shows(): void
    {
        $this->postJson($this->url('auth/otp/send'), ['email' => 'asha@example.com'])
            ->assertOk()
            ->assertJsonPath('data.resend_in', 60)
            ->assertJsonPath('data.expires_in_minutes', 10)
            ->assertJsonPath('data.code_length', 6);

        Mail::assertSent(EmailOtpMail::class, fn (EmailOtpMail $mail): bool => $mail->hasTo('asha@example.com'));

        $this->assertDatabaseHas('email_otps', ['email' => 'asha@example.com', 'consumed_at' => null]);
    }

    public function test_the_code_is_never_stored_in_a_readable_form(): void
    {
        $this->postJson($this->url('auth/otp/send'), ['email' => 'asha@example.com'])->assertOk();

        $code = $this->emailedOtpCode('asha@example.com');
        $stored = EmailOtp::query()->where('email', 'asha@example.com')->sole();

        $this->assertNotSame($code, $stored->code_hash);
        $this->assertStringNotContainsString($code, $stored->code_hash);
    }

    public function test_a_verified_code_creates_the_customer_and_returns_a_session(): void
    {
        $this->postJson($this->url('auth/otp/send'), ['email' => 'Asha@Example.com'])->assertOk();

        $response = $this->postJson($this->url('auth/otp/verify'), [
            'email' => 'Asha@Example.com',
            'code' => $this->emailedOtpCode('asha@example.com'),
            'mode' => 'signup',
            'name' => 'Asha Kulkarni',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.token_type', 'Bearer')
            // Stored lower-cased: one address must not become two accounts.
            ->assertJsonPath('data.user.email', 'asha@example.com')
            ->assertJsonPath('data.user.name', 'Asha Kulkarni')
            ->assertJsonPath('data.user.phone', null)
            ->assertJsonStructure(['data' => ['token', 'expires_at', 'expires_at_iso', 'user' => ['id']]]);

        $this->assertDatabaseHas('users', ['email' => 'asha@example.com']);
        $this->assertNotNull(EmailOtp::query()->sole()->consumed_at);
    }

    public function test_a_returning_customer_keeps_their_record(): void
    {
        $user = User::factory()->create(['email' => 'asha@example.com', 'name' => 'Asha K']);

        $this->postJson($this->url('auth/otp/send'), ['email' => 'asha@example.com'])->assertOk();

        $this->postJson($this->url('auth/otp/verify'), [
            'email' => 'asha@example.com',
            'code' => $this->emailedOtpCode('asha@example.com'),
            'mode' => 'signup',
            // Ignored: a returning customer may have corrected their name in
            // their account, and this field must not undo that.
            'name' => 'Someone Else',
        ])
            ->assertCreated()
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.user.name', 'Asha K');

        $this->assertSame(1, User::query()->count());
    }

    public function test_a_code_can_only_be_used_once(): void
    {
        $this->postJson($this->url('auth/otp/send'), ['email' => 'asha@example.com'])->assertOk();
        $code = $this->emailedOtpCode('asha@example.com');

        $this->postJson($this->url('auth/otp/verify'), ['email' => 'asha@example.com', 'code' => $code, 'mode' => 'signup', 'name' => 'Asha'])
            ->assertCreated();

        $this->postJson($this->url('auth/otp/verify'), ['email' => 'asha@example.com', 'code' => $code, 'mode' => 'signup', 'name' => 'Asha'])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'OTP_INVALID');
    }

    public function test_a_code_does_not_work_for_a_different_address(): void
    {
        $this->postJson($this->url('auth/otp/send'), ['email' => 'asha@example.com'])->assertOk();
        $code = $this->emailedOtpCode('asha@example.com');

        $this->postJson($this->url('auth/otp/verify'), ['email' => 'someone@example.com', 'code' => $code, 'mode' => 'signup', 'name' => 'Asha'])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'OTP_INVALID');

        $this->assertSame(0, User::query()->count());
    }

    public function test_an_expired_code_is_refused_with_its_own_stable_code(): void
    {
        $this->postJson($this->url('auth/otp/send'), ['email' => 'asha@example.com'])->assertOk();
        $code = $this->emailedOtpCode('asha@example.com');

        // The seeded lifetime is ten minutes.
        $this->travel(11)->minutes();

        $this->postJson($this->url('auth/otp/verify'), ['email' => 'asha@example.com', 'code' => $code, 'mode' => 'signup', 'name' => 'Asha'])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'OTP_EXPIRED');

        $this->assertSame(0, User::query()->count());
    }

    public function test_a_wrong_code_burns_an_attempt_and_the_cap_ends_the_code(): void
    {
        $this->postJson($this->url('auth/otp/send'), ['email' => 'asha@example.com'])->assertOk();
        $code = $this->emailedOtpCode('asha@example.com');
        $wrong = $code === '000000' ? '111111' : '000000';

        // Five attempts are seeded; the fifth wrong guess is the last.
        for ($attempt = 1; $attempt <= 4; $attempt++) {
            $this->postJson($this->url('auth/otp/verify'), ['email' => 'asha@example.com', 'code' => $wrong, 'mode' => 'signup', 'name' => 'Asha'])
                ->assertStatus(422)
                ->assertJsonPath('error.code', 'OTP_INVALID');
        }

        $this->postJson($this->url('auth/otp/verify'), ['email' => 'asha@example.com', 'code' => $wrong, 'mode' => 'signup', 'name' => 'Asha'])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'OTP_ATTEMPTS_EXCEEDED');

        // And the real code is dead too - that is the point of the cap.
        $this->postJson($this->url('auth/otp/verify'), ['email' => 'asha@example.com', 'code' => $code, 'mode' => 'signup', 'name' => 'Asha'])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'OTP_ATTEMPTS_EXCEEDED');
    }

    public function test_a_second_code_for_the_same_address_is_refused_during_the_cooldown(): void
    {
        $this->postJson($this->url('auth/otp/send'), ['email' => 'asha@example.com'])->assertOk();

        $this->postJson($this->url('auth/otp/send'), ['email' => 'asha@example.com'])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'OTP_THROTTLED')
            // The wait is in the body, so a client counts down rather than
            // parsing seconds out of an English sentence.
            ->assertJsonPath('error.retry_after', 60);

        $this->assertSame(1, EmailOtp::query()->count());
    }

    public function test_a_resend_after_the_cooldown_retires_the_previous_code(): void
    {
        $this->postJson($this->url('auth/otp/send'), ['email' => 'asha@example.com'])->assertOk();
        $first = $this->emailedOtpCode('asha@example.com');

        $this->travel(61)->seconds();

        $this->postJson($this->url('auth/otp/send'), ['email' => 'asha@example.com'])->assertOk();
        $second = $this->emailedOtpCode('asha@example.com');

        $this->postJson($this->url('auth/otp/verify'), ['email' => 'asha@example.com', 'code' => $first, 'mode' => 'signup', 'name' => 'Asha'])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'OTP_INVALID');

        $this->postJson($this->url('auth/otp/verify'), ['email' => 'asha@example.com', 'code' => $second, 'mode' => 'signup', 'name' => 'Asha'])
            ->assertCreated();
    }

    public function test_sending_a_code_does_not_reveal_whether_the_address_has_an_account(): void
    {
        User::factory()->create(['email' => 'known@example.com']);

        $known = $this->postJson($this->url('auth/otp/send'), ['email' => 'known@example.com'])->assertOk();
        $unknown = $this->postJson($this->url('auth/otp/send'), ['email' => 'stranger@example.com'])->assertOk();

        $this->assertSame($known->json('data'), $unknown->json('data'));
    }

    public function test_a_disabled_customer_cannot_sign_in(): void
    {
        $user = User::factory()->disabled()->create(['email' => 'asha@example.com']);

        $this->postJson($this->url('auth/otp/send'), ['email' => 'asha@example.com'])->assertOk();

        $this->postJson($this->url('auth/otp/verify'), [
            'email' => 'asha@example.com',
            'code' => $this->emailedOtpCode('asha@example.com'),
            'mode' => 'login',
        ])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'CUSTOMER_DISABLED');

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_a_login_needs_only_the_code(): void
    {
        $user = User::factory()->create(['email' => 'asha@example.com', 'name' => 'Asha K']);

        $this->postJson($this->url('auth/otp/send'), ['email' => 'asha@example.com'])->assertOk();

        $this->postJson($this->url('auth/otp/verify'), [
            'email' => 'asha@example.com',
            'code' => $this->emailedOtpCode('asha@example.com'),
            'mode' => 'login',
        ])
            ->assertCreated()
            ->assertJsonPath('data.user.id', $user->id);
    }

    public function test_a_login_with_no_account_keeps_the_code_live_for_the_sign_up(): void
    {
        $this->postJson($this->url('auth/otp/send'), ['email' => 'asha@example.com'])->assertOk();
        $code = $this->emailedOtpCode('asha@example.com');

        $this->postJson($this->url('auth/otp/verify'), ['email' => 'asha@example.com', 'code' => $code, 'mode' => 'login'])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'ACCOUNT_NOT_FOUND')
            ->assertJsonPath('error.errors.name.0', 'There is no FLOREX account for this email yet. Enter your name to create one.');

        $this->assertSame(0, User::query()->count());
        $this->assertNull(EmailOtp::query()->sole()->consumed_at);

        $this->postJson($this->url('auth/otp/verify'), [
            'email' => 'asha@example.com', 'code' => $code, 'mode' => 'signup', 'name' => 'Asha Kulkarni',
        ])
            ->assertCreated()
            ->assertJsonPath('data.user.name', 'Asha Kulkarni');

        $this->assertNotNull(EmailOtp::query()->sole()->consumed_at);
    }

    public function test_a_sign_up_needs_a_name_and_every_verify_needs_a_mode(): void
    {
        $this->postJson($this->url('auth/otp/verify'), ['email' => 'asha@example.com', 'code' => '123456', 'mode' => 'signup'])
            ->assertStatus(422)
            ->assertJsonPath('error.errors.name.0', 'Please enter your name.');

        $this->postJson($this->url('auth/otp/verify'), ['email' => 'asha@example.com', 'code' => '123456'])
            ->assertStatus(422)
            ->assertJsonPath('error.errors.mode.0', 'Say whether this is a login or a sign-up.');
    }

    public function test_a_missing_address_is_a_field_error(): void
    {
        $this->postJson($this->url('auth/otp/send'), [])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_FAILED')
            ->assertJsonPath('error.errors.email.0', 'Please enter your email address.');
    }

    public function test_a_code_of_the_wrong_length_is_a_field_error(): void
    {
        $this->postJson($this->url('auth/otp/verify'), ['email' => 'asha@example.com', 'code' => '123', 'mode' => 'signup', 'name' => 'Asha'])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_FAILED')
            ->assertJsonPath('error.errors.code.0', 'The code is 6 digits.');
    }

    public function test_refresh_issues_a_new_token_and_retires_the_old_one(): void
    {
        [$user, $token] = $this->customerWithToken();

        $fresh = $this->asCustomer($token, 'POST', 'auth/refresh')
            ->assertOk()
            ->json('data.token');

        $this->assertNotSame($token, $fresh);

        // The retired token no longer authenticates; the new one does.
        $this->asCustomer($token, 'GET', 'me')->assertStatus(401);
        $this->asCustomer($fresh, 'GET', 'me')->assertOk()->assertJsonPath('data.id', $user->id);
    }

    public function test_logout_revokes_only_the_token_that_asked(): void
    {
        [$user, $app] = $this->customerWithToken();
        $web = $user->createToken('web')->plainTextToken;

        $this->asCustomer($app, 'POST', 'auth/logout')->assertOk();

        $this->asCustomer($app, 'GET', 'me')->assertStatus(401);
        $this->asCustomer($web, 'GET', 'me')->assertOk();
    }

    public function test_the_protected_endpoints_refuse_an_anonymous_caller(): void
    {
        $this->getJson($this->url('me'))
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }
}
