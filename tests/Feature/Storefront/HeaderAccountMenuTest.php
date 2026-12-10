<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

/**
 * The header's account action: a sign-in link for a guest, a dropdown of the
 * account pages and Sign out for a signed-in customer.
 */
class HeaderAccountMenuTest extends StorefrontTestCase
{
    public function test_a_guest_gets_a_link_to_sign_in(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('href="'.route('login').'"', false)
            ->assertSeeText('Login')
            ->assertDontSee('class="account-menu"', false);
    }

    public function test_a_signed_in_customer_gets_the_account_dropdown(): void
    {
        $this->signIn(['name' => 'Asha Patil', 'email' => 'asha@example.com']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('class="account-menu"', false)
            ->assertSeeInOrder(['Asha', 'Asha Patil', 'asha@example.com'])
            ->assertSee('href="'.route('account.orders.index').'"', false)
            ->assertSee('href="'.route('account.profile').'"', false)
            ->assertSee('action="'.route('logout').'"', false);
    }
}
