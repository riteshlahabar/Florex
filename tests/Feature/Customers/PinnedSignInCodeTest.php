<?php

declare(strict_types=1);

namespace Tests\Feature\Customers;

use Florex\Customers\Actions\SendEmailOtpAction;
use Florex\Customers\Actions\VerifyEmailOtpAction;
use Florex\Customers\Database\Seeders\OtpSettingsSeeder;
use Florex\Customers\Support\SignInCodeFactory;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\DomainTestCase;

/**
 * The pinned testing sign-in code (`AUTH_TEST_SIGN_IN_CODE`).
 *
 * A fixed code is a key to every account, so the tests that matter here are
 * the ones proving where it does *not* work: in the test suite, and when it
 * is not the length the verify screen asks for.
 */
class PinnedSignInCodeTest extends DomainTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(OtpSettingsSeeder::class);
    }

    /** The suite runs in `testing`, where a pin is refused. */
    private function onADeveloperMachine(): void
    {
        app()->detectEnvironment(fn (): string => 'local');
    }

    public function test_no_pin_configured_gives_a_random_code_of_the_configured_length(): void
    {
        config([SignInCodeFactory::CONFIG_KEY => null]);

        $factory = app(SignInCodeFactory::class);

        $this->assertNull($factory->pinned());
        $this->assertMatchesRegularExpression('/^\d{6}$/', $factory->make());
    }

    public function test_a_pinned_code_is_used_on_a_developer_machine(): void
    {
        $this->onADeveloperMachine();
        config([SignInCodeFactory::CONFIG_KEY => '123456']);

        $this->assertSame('123456', app(SignInCodeFactory::class)->make());
    }

    public function test_a_pinned_code_is_refused_while_the_suite_runs(): void
    {
        config([SignInCodeFactory::CONFIG_KEY => '123456']);

        /*
         | The suite runs in `testing`. A fixed code there would make a retired
         | code indistinguishable from a live one - both the same string - and
         | AuthTest's "a resend retires the previous code" would pass on a lie.
         */
        $this->assertNull(app(SignInCodeFactory::class)->pinned());
    }

    public function test_a_pinned_code_is_used_on_a_server_too(): void
    {
        config([SignInCodeFactory::CONFIG_KEY => '123456']);

        app()->detectEnvironment(fn (): string => 'production');

        $this->assertSame('123456', app(SignInCodeFactory::class)->make());
    }

    public function test_no_email_is_sent_and_the_pin_signs_in_while_a_code_is_pinned(): void
    {
        $this->onADeveloperMachine();
        config([SignInCodeFactory::CONFIG_KEY => '123456']);
        Mail::fake();

        app(SendEmailOtpAction::class)->handle('tester@example.com');

        Mail::assertNothingSent();
        $this->assertSame(
            'tester@example.com',
            app(VerifyEmailOtpAction::class)->handle('tester@example.com', '123456'),
        );
    }

    public function test_a_pin_of_the_wrong_length_is_ignored_rather_than_trusted(): void
    {
        $this->onADeveloperMachine();
        config([SignInCodeFactory::CONFIG_KEY => '1234']);

        $factory = app(SignInCodeFactory::class);

        $this->assertNull($factory->pinned());
        $this->assertMatchesRegularExpression('/^\d{6}$/', $factory->make());
    }

    public function test_a_non_numeric_pin_is_ignored(): void
    {
        $this->onADeveloperMachine();
        config([SignInCodeFactory::CONFIG_KEY => 'abcdef']);

        $this->assertNull(app(SignInCodeFactory::class)->pinned());
    }

    public function test_the_pin_still_obeys_the_code_length_setting(): void
    {
        $this->onADeveloperMachine();
        // An admin shortened the code; the six-digit pin no longer fits it.
        $this->setSettings(['otp.code_length' => '5']);

        config([SignInCodeFactory::CONFIG_KEY => '123456']);

        $factory = app(SignInCodeFactory::class);

        $this->assertNull($factory->pinned());
        $this->assertMatchesRegularExpression('/^\d{5}$/', $factory->make());
    }
}
