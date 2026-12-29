<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Admin\Models\AdminUser;
use Florex\Customers\Models\User;

/**
 * Admin sign-in.
 *
 * The admin guard is separate from the customer one on purpose: a signed-in
 * customer is not partway to being staff, and the two sessions must not be
 * able to stand in for each other.
 */
class AdminAuthTest extends AdminTestCase
{
    public function test_the_sign_in_screen_renders(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('FLOREX admin')
            ->assertSee('Password', false);
    }

    /**
     * The eye is a Feather icon and its script finds the field beside it: the
     * theme's own version showed an empty box and looked for another field name.
     */
    public function test_the_password_can_be_shown_and_hidden(): void
    {
        $page = (string) $this->get('/admin/login')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<input id="password"[^>]*>\s*<button type="button" class="show-hide /', $page);
        $this->assertStringContainsString('data-feather="eye"', $page);
        $this->assertStringContainsString('data-feather="eye-off"', $page);

        $js = (string) file_get_contents(public_path('admin/cuba/js/script.js'));
        $this->assertStringContainsString('$(".show-hide").on("click"', $js);
        $this->assertStringNotContainsString('login[password]', $js);
    }

    public function test_an_admin_can_sign_in(): void
    {
        $admin = $this->admin();

        $this->post('/admin/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertNotNull($admin->fresh()?->last_login_at);
    }

    public function test_a_wrong_password_is_refused(): void
    {
        $admin = $this->admin();

        $this->post('/admin/login', [
            'email' => $admin->email,
            'password' => 'not-the-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest('admin');
    }

    public function test_a_disabled_admin_cannot_sign_in_and_is_told_nothing_extra(): void
    {
        $admin = AdminUser::factory()->manager()->disabled()->create();

        $response = $this->post('/admin/login', [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $this->assertGuest('admin');

        // The same wording as a wrong password: that the account exists but is
        // disabled is more than an unauthenticated caller needs to know.
        $response->assertSessionHasErrors([
            'email' => 'Those details do not match our records.',
        ]);
    }

    public function test_a_customer_cannot_sign_in_to_the_admin_panel(): void
    {
        // Customers are phone-keyed with no password at all, and live in a
        // different table - there is nothing here for them to authenticate
        // against even if they knew an email.
        $customer = User::factory()->create(['email' => 'customer@example.com']);

        $this->post('/admin/login', [
            'email' => (string) $customer->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest('admin');
    }

    public function test_a_signed_in_customer_is_still_a_guest_to_the_admin_panel(): void
    {
        $customer = User::factory()->create();

        // Authenticated on the customer guard, which must buy nothing here.
        $this->actingAs($customer)
            ->get('/admin/dashboard')
            ->assertRedirect(route('admin.login'));

        $this->assertGuest('admin');
    }

    public function test_a_guest_is_sent_to_the_admin_sign_in_not_the_customer_one(): void
    {
        $this->get('/admin/dashboard')->assertRedirect(route('admin.login'));
        $this->get('/admin/orders')->assertRedirect(route('admin.login'));
    }

    public function test_an_admin_can_sign_out(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')
            ->post('/admin/logout')
            ->assertRedirect(route('admin.login'));

        $this->assertGuest('admin');
    }

    public function test_the_sign_in_is_throttled(): void
    {
        $admin = $this->admin();

        // Five attempts per five minutes, keyed by email and ip.
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post('/admin/login', ['email' => $admin->email, 'password' => 'wrong']);
        }

        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'wrong'])
            ->assertStatus(429);
    }
}
