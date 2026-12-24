<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use Florex\Customers\Database\Seeders\OtpSettingsSeeder;
use Florex\Customers\Models\PhoneOtp;
use Florex\Customers\Models\User;
use Tests\Support\InteractsWithWhatsAppOtp;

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
    use InteractsWithWhatsAppOtp;

    protected function setUp(): void
    {
        parent::setUp();

        // The code's length, lifetime, cooldown and attempt cap are settings.
        $this->seed(OtpSettingsSeeder::class);

        $this->fakeWhatsApp();
    }

    public function test_sending_a_code_answers_with_the_window_the_client_shows(): void
    {
        $this->postJson($this->url('auth/otp/send'), ['phone' => '9876543210'])
            ->assertOk()
            ->assertJsonPath('data.resend_in', 60)
            ->assertJsonPath('data.expires_in_minutes', 10)
            ->assertJsonPath('data.code_length', 6);

        $this->assertCount(1, $this->whatsApp->messagesTo('9876543210'));

        $this->assertDatabaseHas('phone_otps', ['phone' => '9876543210', 'consumed_at' => null]);
    }

    public function test_the_code_is_never_stored_in_a_readable_form(): void
    {
        $this->postJson($this->url('auth/otp/send'), ['phone' => '9876543210'])->assertOk();

        $code = $this->whatsAppOtpCode('9876543210');
        $stored = PhoneOtp::query()->where('phone', '9876543210')->sole();

        $this->assertNotSame($code, $stored->code_hash);
        $this->assertStringNotContainsString($code, $stored->code_hash);
    }

    public function test_a_verified_code_creates_the_customer_and_returns_a_session(): void
    {
        $this->postJson($this->url('auth/otp/send'), ['phone' => '+91 98765 43210'])->assertOk();

        $response = $this->postJson($this->url('auth/otp/verify'), [
            'phone' => '+91 98765 43210',
            'code' => $this->whatsAppOtpCode('9876543210'),
            'mode' => 'signup',
            ...$this->signUpFields(),
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.token_type', 'Bearer')
            // Stored as 10 digits: one number must not become two accounts.
            ->assertJsonPath('data.user.phone', '9876543210')
            ->assertJsonPath('data.user.customer_type', 'individual')
            ->assertJsonPath('data.user.name', 'Asha Kulkarni')
            ->assertJsonPath('data.user.email', 'asha@example.com')
            ->assertJsonStructure(['data' => ['token', 'expires_at', 'expires_at_iso', 'user' => ['id']]]);

        $this->assertDatabaseHas('users', ['phone' => '9876543210']);
        $this->assertNotNull(PhoneOtp::query()->sole()->consumed_at);
    }

    public function test_a_returning_customer_keeps_their_record(): void
    {
        $user = User::factory()->create(['phone' => '9876543210', 'name' => 'Asha K']);

        $this->postJson($this->url('auth/otp/send'), ['phone' => '9876543210'])->assertOk();

        $this->postJson($this->url('auth/otp/verify'), [
            'phone' => '9876543210',
            'code' => $this->whatsAppOtpCode('9876543210'),
            'mode' => 'signup',
            // Ignored: a returning customer may have corrected their name in
            // their account, and this field must not undo that.
            ...$this->signUpFields(['name' => 'Someone Else']),
        ])
            ->assertCreated()
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.user.name', 'Asha K');

        $this->assertSame(1, User::query()->count());
    }

    public function test_a_code_can_only_be_used_once(): void
    {
        $this->postJson($this->url('auth/otp/send'), ['phone' => '9876543210'])->assertOk();
        $code = $this->whatsAppOtpCode('9876543210');

        $this->postJson($this->url('auth/otp/verify'), ['phone' => '9876543210', 'code' => $code, 'mode' => 'signup', ...$this->signUpFields()])
            ->assertCreated();

        $this->postJson($this->url('auth/otp/verify'), ['phone' => '9876543210', 'code' => $code, 'mode' => 'signup', ...$this->signUpFields()])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'OTP_INVALID');
    }

    public function test_a_code_does_not_work_for_a_different_address(): void
    {
        $this->postJson($this->url('auth/otp/send'), ['phone' => '9876543210'])->assertOk();
        $code = $this->whatsAppOtpCode('9876543210');

        $this->postJson($this->url('auth/otp/verify'), ['phone' => '9000000002', 'code' => $code, 'mode' => 'signup', ...$this->signUpFields()])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'OTP_INVALID');

        $this->assertSame(0, User::query()->count());
    }

    public function test_an_expired_code_is_refused_with_its_own_stable_code(): void
    {
        $this->postJson($this->url('auth/otp/send'), ['phone' => '9876543210'])->assertOk();
        $code = $this->whatsAppOtpCode('9876543210');

        // The seeded lifetime is ten minutes.
        $this->travel(11)->minutes();

        $this->postJson($this->url('auth/otp/verify'), ['phone' => '9876543210', 'code' => $code, 'mode' => 'signup', ...$this->signUpFields()])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'OTP_EXPIRED');

        $this->assertSame(0, User::query()->count());
    }

    public function test_a_wrong_code_burns_an_attempt_and_the_cap_ends_the_code(): void
    {
        $this->postJson($this->url('auth/otp/send'), ['phone' => '9876543210'])->assertOk();
        $code = $this->whatsAppOtpCode('9876543210');
        $wrong = $code === '000000' ? '111111' : '000000';

        // Five attempts are seeded; the fifth wrong guess is the last.
        for ($attempt = 1; $attempt <= 4; $attempt++) {
            $this->postJson($this->url('auth/otp/verify'), ['phone' => '9876543210', 'code' => $wrong, 'mode' => 'signup', ...$this->signUpFields()])
                ->assertStatus(422)
                ->assertJsonPath('error.code', 'OTP_INVALID');
        }

        $this->postJson($this->url('auth/otp/verify'), ['phone' => '9876543210', 'code' => $wrong, 'mode' => 'signup', ...$this->signUpFields()])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'OTP_ATTEMPTS_EXCEEDED');

        // And the real code is dead too - that is the point of the cap.
        $this->postJson($this->url('auth/otp/verify'), ['phone' => '9876543210', 'code' => $code, 'mode' => 'signup', ...$this->signUpFields()])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'OTP_ATTEMPTS_EXCEEDED');
    }

    public function test_a_second_code_for_the_same_address_is_refused_during_the_cooldown(): void
    {
        $this->postJson($this->url('auth/otp/send'), ['phone' => '9876543210'])->assertOk();

        $this->postJson($this->url('auth/otp/send'), ['phone' => '9876543210'])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'OTP_THROTTLED')
            // The wait is in the body, so a client counts down rather than
            // parsing seconds out of an English sentence.
            ->assertJsonPath('error.retry_after', 60);

        $this->assertSame(1, PhoneOtp::query()->count());
    }

    public function test_a_resend_after_the_cooldown_retires_the_previous_code(): void
    {
        $this->postJson($this->url('auth/otp/send'), ['phone' => '9876543210'])->assertOk();
        $first = $this->whatsAppOtpCode('9876543210');

        $this->travel(61)->seconds();

        $this->postJson($this->url('auth/otp/send'), ['phone' => '9876543210'])->assertOk();
        $second = $this->whatsAppOtpCode('9876543210');

        $this->postJson($this->url('auth/otp/verify'), ['phone' => '9876543210', 'code' => $first, 'mode' => 'signup', ...$this->signUpFields()])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'OTP_INVALID');

        $this->postJson($this->url('auth/otp/verify'), ['phone' => '9876543210', 'code' => $second, 'mode' => 'signup', ...$this->signUpFields()])
            ->assertCreated();
    }

    public function test_sending_a_code_does_not_reveal_whether_the_address_has_an_account(): void
    {
        User::factory()->create(['phone' => '9000000001']);

        $known = $this->postJson($this->url('auth/otp/send'), ['phone' => '9000000001'])->assertOk();
        $unknown = $this->postJson($this->url('auth/otp/send'), ['phone' => '9000000002'])->assertOk();

        $this->assertSame($known->json('data'), $unknown->json('data'));
    }

    public function test_a_disabled_customer_cannot_sign_in(): void
    {
        $user = User::factory()->disabled()->create(['phone' => '9876543210']);

        $this->postJson($this->url('auth/otp/send'), ['phone' => '9876543210'])->assertOk();

        $this->postJson($this->url('auth/otp/verify'), [
            'phone' => '9876543210',
            'code' => $this->whatsAppOtpCode('9876543210'),
            'mode' => 'login',
        ])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'CUSTOMER_DISABLED');

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_a_login_needs_only_the_code(): void
    {
        $user = User::factory()->create(['phone' => '9876543210', 'name' => 'Asha K']);

        $this->postJson($this->url('auth/otp/send'), ['phone' => '9876543210'])->assertOk();

        $this->postJson($this->url('auth/otp/verify'), [
            'phone' => '9876543210',
            'code' => $this->whatsAppOtpCode('9876543210'),
            'mode' => 'login',
        ])
            ->assertCreated()
            ->assertJsonPath('data.user.id', $user->id);
    }

    public function test_a_login_with_no_account_keeps_the_code_live_for_the_sign_up(): void
    {
        $this->postJson($this->url('auth/otp/send'), ['phone' => '9876543210'])->assertOk();
        $code = $this->whatsAppOtpCode('9876543210');

        $this->postJson($this->url('auth/otp/verify'), ['phone' => '9876543210', 'code' => $code, 'mode' => 'login'])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'ACCOUNT_NOT_FOUND')
            ->assertJsonPath('error.errors.name.0', 'There is no FLOREX account for this number yet. Fill in your details to create one.');

        $this->assertSame(0, User::query()->count());
        $this->assertNull(PhoneOtp::query()->sole()->consumed_at);

        $this->postJson($this->url('auth/otp/verify'), [
            'phone' => '9876543210', 'code' => $code, 'mode' => 'signup', ...$this->signUpFields(), ])
            ->assertCreated()
            ->assertJsonPath('data.user.name', 'Asha Kulkarni');

        $this->assertNotNull(PhoneOtp::query()->sole()->consumed_at);
    }

    public function test_a_sign_up_needs_a_name_and_every_verify_needs_a_mode(): void
    {
        $this->postJson($this->url('auth/otp/verify'), ['phone' => '9876543210', 'code' => '123456', 'mode' => 'signup'])
            ->assertStatus(422)
            ->assertJsonPath('error.errors.name.0', 'Please enter your name.');

        $this->postJson($this->url('auth/otp/verify'), ['phone' => '9876543210', 'code' => '123456'])
            ->assertStatus(422)
            ->assertJsonPath('error.errors.mode.0', 'Say whether this is a login or a sign-up.');
    }

    public function test_a_missing_address_is_a_field_error(): void
    {
        $this->postJson($this->url('auth/otp/send'), [])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_FAILED')
            ->assertJsonPath('error.errors.phone.0', 'Please enter your mobile number.');
    }

    public function test_a_code_of_the_wrong_length_is_a_field_error(): void
    {
        $this->postJson($this->url('auth/otp/verify'), ['phone' => '9876543210', 'code' => '123', 'mode' => 'signup', ...$this->signUpFields()])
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

    public function test_a_business_sign_up_needs_its_name_and_a_valid_gstin(): void
    {
        $verify = ['phone' => '9876543210', 'code' => '123456', 'mode' => 'signup'];

        $this->postJson($this->url('auth/otp/verify'), $verify + $this->signUpFields(['customer_type' => 'business', 'gstin' => '123']))
            ->assertStatus(422)
            ->assertJsonPath('error.errors.business_name.0', 'Please enter your business name.')
            ->assertJsonPath('error.errors.gstin.0', 'Enter a valid 15-character GSTIN, or leave it empty.');

        $this->postJson($this->url('auth/otp/send'), ['phone' => '9876543210'])->assertOk();

        $this->postJson($this->url('auth/otp/verify'), [
            'phone' => '9876543210', 'code' => $this->whatsAppOtpCode('9876543210'), 'mode' => 'signup',
            ...$this->signUpFields(['customer_type' => 'business', 'business_name' => 'Asha Flowers', 'gstin' => '27abcde1234f1z5']),
        ])
            ->assertCreated()
            ->assertJsonPath('data.user.business_name', 'Asha Flowers')
            ->assertJsonPath('data.user.gstin', '27ABCDE1234F1Z5');
    }

    public function test_an_email_on_another_account_is_refused_and_the_code_stays_live(): void
    {
        User::factory()->create(['email' => 'asha@example.com']);

        $this->postJson($this->url('auth/otp/send'), ['phone' => '9876543210'])->assertOk();
        $verify = ['phone' => '9876543210', 'code' => $this->whatsAppOtpCode('9876543210'), 'mode' => 'signup'];

        $this->postJson($this->url('auth/otp/verify'), $verify + $this->signUpFields())
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'EMAIL_IN_USE');

        $this->postJson($this->url('auth/otp/verify'), $verify + $this->signUpFields(['email' => 'asha.k@example.com']))
            ->assertCreated();
    }

    public function test_a_code_whatsapp_did_not_take_can_be_asked_for_again_at_once(): void
    {
        $this->whatsApp->isDown = true;

        $this->postJson($this->url('auth/otp/send'), ['phone' => '9876543210'])
            ->assertJsonPath('error.code', 'OTP_SEND_FAILED');

        $this->whatsApp->isDown = false;

        $this->postJson($this->url('auth/otp/send'), ['phone' => '9876543210'])->assertOk();
    }
}
