<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Admin\Models\AdminUser;
use Florex\Customers\Models\User;
use Illuminate\Auth\SessionGuard;
use Illuminate\Support\Facades\Auth;

/**
 * The storefront and the admin panel share one session cookie. Signing out of
 * one must not sign the same browser out of the other.
 */
class SignOutKeepsTheOtherGuardTest extends StorefrontTestCase
{
    private User $customer;

    private AdminUser $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = User::factory()->create()->refresh();
        $this->admin = AdminUser::factory()->create();

        $this->withSession([
            $this->guard('web')->getName() => $this->customer->id,
            $this->guard('admin')->getName() => $this->admin->id,
        ]);
    }

    public function test_a_customer_sign_out_keeps_the_admin_signed_in(): void
    {
        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->app['auth']->forgetGuards();

        $this->assertGuest('web');
        $this->assertAuthenticatedAs($this->admin, 'admin');
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_an_admin_sign_out_keeps_the_customer_signed_in(): void
    {
        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
        // auth:admin made `admin` the default guard for this test's app; a
        // real next request starts on `web` again.
        Auth::shouldUse('web');
        $this->app['auth']->forgetGuards();

        $this->assertGuest('admin');
        $this->assertAuthenticatedAs($this->customer, 'web');
        $this->get(route('account.dashboard'))->assertOk();
    }

    private function guard(string $name): SessionGuard
    {
        /** @var SessionGuard $guard */
        $guard = Auth::guard($name);

        return $guard;
    }
}
