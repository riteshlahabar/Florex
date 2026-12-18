<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use Florex\Customers\Http\Middleware\LogOutDisabledCustomer;
use Florex\Customers\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Admin\AdminTestCase;

/**
 * M1: disabling a customer signs them out of the website too, not only the app.
 */
class DisabledCustomerSignOutTest extends AdminTestCase
{
    public function test_disabling_deletes_the_customers_web_sessions_and_rotates_the_remember_token(): void
    {
        $customer = User::factory()->create();
        $customer->forceFill(['remember_token' => 'old-remember-token'])->save();
        $other = User::factory()->create();

        foreach ([[$customer->id, 'a'], [$customer->id, 'b'], [$other->id, 'c']] as [$userId, $id]) {
            DB::table('sessions')->insert([
                'id' => $id, 'user_id' => $userId, 'payload' => '', 'last_activity' => time(),
            ]);
        }

        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.customers.toggle', $customer))
            ->assertRedirect();

        $this->assertSame(0, DB::table('sessions')->where('user_id', $customer->id)->count());
        $this->assertSame(1, DB::table('sessions')->where('user_id', $other->id)->count());
        $this->assertNotSame('old-remember-token', $customer->refresh()->remember_token);
    }

    public function test_a_signed_in_customer_who_is_disabled_is_logged_out_at_the_next_request(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer);
        $this->get(route('account.dashboard'))->assertOk();

        $customer->forceFill(['is_active' => false])->save();

        $this->get(route('account.dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', LogOutDisabledCustomer::MESSAGE);

        $this->assertGuest('web');
    }

    public function test_an_active_customer_is_left_signed_in(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)->get(route('account.dashboard'))->assertOk();
        $this->assertAuthenticatedAs($customer, 'web');
    }
}
