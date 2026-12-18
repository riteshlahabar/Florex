<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Customers\Models\User;

/**
 * The account sidebar's `.account-avatar`: the customer's photo when one is
 * set (uploaded from the app), otherwise their initials.
 */
class AccountAvatarTest extends StorefrontTestCase
{
    public function test_the_sidebar_shows_initials_without_a_photo(): void
    {
        $this->actingAs($this->customer());

        $this->get(route('account.dashboard'))
            ->assertOk()
            ->assertSee('<div class="account-avatar">', false)
            ->assertSee('AK')
            ->assertDontSee('uploads/avatars/', false);
    }

    public function test_the_sidebar_shows_the_photo_when_set(): void
    {
        $customer = $this->customer();
        $customer->forceFill(['avatar' => 'uploads/avatars/2026/12/abc.jpg'])->save();
        $this->actingAs($customer);

        $this->get(route('account.dashboard'))
            ->assertOk()
            ->assertSee('<img src="'.asset('uploads/avatars/2026/12/abc.jpg').'" alt="Asha Kulkarni">', false);
    }

    /**
     * Refreshed, so database defaults such as is_active are hydrated.
     */
    private function customer(): User
    {
        return User::factory()->create(['name' => 'Asha Kulkarni'])->refresh();
    }
}
