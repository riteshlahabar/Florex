<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Customers\Database\Seeders\OtpSettingsSeeder;
use Florex\Customers\Models\EmailOtp;
use Florex\Customers\Models\User;
use Illuminate\Support\Facades\Mail;
use Tests\Support\InteractsWithEmailedOtp;

/**
 * Storefront sign-in, end to end: address, then the code from the email.
 *
 * The two screens share one session key for the address, which is the whole
 * security model of the web flow - so the tests that matter are the ones
 * proving the second screen cannot be driven without the first.
 */
class EmailOtpLoginTest extends StorefrontTestCase
{
    use InteractsWithEmailedOtp;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(OtpSettingsSeeder::class);

        Mail::fake();
    }

    public function test_a_new_customer_signs_up_with_a_name_then_only_the_code(): void
    {
        $this->post(route('register.store'), ['name' => 'Asha Kulkarni', 'email' => 'Asha@Example.com'])
            ->assertRedirect(route('login.verify'));

        $this->get(route('login.verify'))
            ->assertOk()
            ->assertSee('Asha@Example.com')
            ->assertSee('6-digit code')
            ->assertDontSee('name="name"', false);

        $this->post(route('login.confirm'), ['code' => $this->emailedOtpCode('asha@example.com')])
            ->assertRedirect(route('account.dashboard'));

        $this->assertAuthenticated();

        $user = User::query()->sole();
        $this->assertSame('asha@example.com', $user->email);
        $this->assertSame('Asha Kulkarni', $user->name);

        // The pending sign-in is dropped from the session once it has been used.
        $this->assertNull(session('florex.pending_sign_in'));
    }

    public function test_the_sign_up_step_answers_per_field(): void
    {
        $this->post(route('register.store'), ['name' => '', 'email' => 'asha@example.com'])
            ->assertSessionHasErrors(['name' => 'Please enter your name.']);

        $this->assertSame(0, EmailOtp::query()->count());
    }

    public function test_a_returning_customer_logs_in_with_only_the_code(): void
    {
        User::factory()->create(['email' => 'asha@example.com', 'name' => 'Asha K']);

        $this->post(route('login.store'), ['email' => 'asha@example.com'])->assertRedirect(route('login.verify'));
        $this->get(route('login.verify'))->assertOk()->assertDontSee('name="name"', false);

        $this->post(route('login.confirm'), ['code' => $this->emailedOtpCode('asha@example.com')])
            ->assertRedirect(route('account.dashboard'));

        $this->assertAuthenticated();
        $this->assertSame('Asha K', User::query()->sole()->name);
    }

    public function test_a_login_with_no_account_asks_for_a_name_and_the_same_code_signs_up(): void
    {
        $this->post(route('login.store'), ['email' => 'asha@example.com']);
        $code = $this->emailedOtpCode('asha@example.com');

        $this->post(route('login.confirm'), ['code' => $code])
            ->assertSessionHasErrors(['name' => 'There is no FLOREX account for this email yet. Enter your name to create one.']);

        $this->assertGuest();
        $this->assertSame(0, User::query()->count());
        $this->get(route('login.verify'))->assertSee('name="name"', false);

        $this->post(route('login.confirm'), ['code' => $code, 'name' => 'Asha Kulkarni'])
            ->assertRedirect(route('account.dashboard'));

        $this->assertAuthenticated();
        $this->assertSame('Asha Kulkarni', User::query()->sole()->name);
    }

    public function test_signing_up_with_an_address_that_has_an_account_signs_in_and_keeps_the_name(): void
    {
        User::factory()->create(['email' => 'asha@example.com', 'name' => 'Asha K']);

        $this->post(route('register.store'), ['name' => 'Someone Else', 'email' => 'asha@example.com']);

        $this->post(route('login.confirm'), ['code' => $this->emailedOtpCode('asha@example.com')])
            ->assertRedirect(route('account.dashboard'));

        $this->assertAuthenticated();
        $this->assertSame('Asha K', User::query()->sole()->name);
    }

    public function test_the_verify_screen_restarts_the_flow_without_an_address(): void
    {
        $this->get(route('login.verify'))->assertRedirect(route('login'));
        $this->post(route('login.confirm'), ['code' => '123456'])->assertRedirect(route('login'));
        $this->post(route('login.resend'))->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertSame(0, EmailOtp::query()->count());
    }

    public function test_a_wrong_code_answers_on_the_code_field(): void
    {
        $this->post(route('login.store'), ['email' => 'asha@example.com']);
        $code = $this->emailedOtpCode('asha@example.com');

        $this->post(route('login.confirm'), ['code' => $code === '000000' ? '111111' : '000000'])
            ->assertSessionHasErrors(['code' => 'That code is not right. Please check the email and try again.']);

        $this->assertGuest();
    }

    public function test_a_resend_inside_the_cooldown_is_refused_on_the_screen(): void
    {
        $this->post(route('login.store'), ['email' => 'asha@example.com']);

        $this->post(route('login.resend'))
            ->assertSessionHasErrors('code');

        $this->assertSame(1, EmailOtp::query()->count());
    }

    public function test_a_resend_after_the_cooldown_sends_another_code(): void
    {
        $this->post(route('login.store'), ['email' => 'asha@example.com']);

        $this->travel(61)->seconds();

        $this->post(route('login.resend'))
            ->assertSessionHas('status', 'A new code is on its way to asha@example.com.');

        $this->assertSame(2, EmailOtp::query()->count());
    }

    public function test_the_address_step_answers_per_field(): void
    {
        $this->post(route('login.store'), ['email' => ''])
            ->assertSessionHasErrors(['email' => 'Please enter your email address.']);

        $this->post(route('login.store'), ['email' => 'not-an-address'])
            ->assertSessionHasErrors(['email' => 'Enter a valid email address, like you@example.com.']);

        $this->assertSame(0, EmailOtp::query()->count());
    }

    public function test_a_disabled_customer_is_refused_at_the_code_step(): void
    {
        User::factory()->disabled()->create(['email' => 'asha@example.com']);

        $this->post(route('login.store'), ['email' => 'asha@example.com']);

        $this->post(route('login.confirm'), ['code' => $this->emailedOtpCode('asha@example.com')])
            ->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    public function test_signing_in_moves_the_guest_cart_to_the_customer(): void
    {
        User::factory()->create(['email' => 'asha@example.com']);
        $this->post(route('login.store'), ['email' => 'asha@example.com']);
        $code = $this->emailedOtpCode('asha@example.com');

        $this->withSession(['florex.cart_token' => 'guest-token'])
            ->post(route('login.confirm'), ['code' => $code])
            ->assertRedirect(route('account.dashboard'));

        $this->assertAuthenticated();
        // The token is consumed by the merge, whatever the guest cart held.
        $this->assertNull(session('florex.cart_token'));
    }
}
