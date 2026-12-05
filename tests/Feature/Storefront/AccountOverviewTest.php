<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Cart\Models\Wishlist;
use Florex\Catalog\Models\Product;
use Florex\Customers\Actions\BuildAccountOverviewAction;
use Florex\Customers\Models\User;
use Florex\Orders\Models\Order;

/**
 * The dashboard's "at a glance" counts: total orders, orders still on their
 * way, and saved flowers - each the signed-in customer's own.
 */
class AccountOverviewTest extends StorefrontTestCase
{
    public function test_the_counts_cover_only_the_given_customer(): void
    {
        $customer = User::factory()->create();
        $other = User::factory()->create();

        Order::factory()->awaitingConfirmation()->create(['user_id' => $customer->id]);
        Order::factory()->confirmed()->create(['user_id' => $customer->id]);
        Order::factory()->delivered()->create(['user_id' => $customer->id]);
        Order::factory()->create(['user_id' => $customer->id]); // pending payment
        Order::factory()->confirmed()->create(['user_id' => $other->id]);

        Wishlist::query()->create(['user_id' => $customer->id, 'product_id' => Product::factory()->create()->id]);
        Wishlist::query()->create(['user_id' => $other->id, 'product_id' => Product::factory()->create()->id]);

        $this->assertSame(
            ['orders' => 4, 'in_progress' => 2, 'wishlist' => 1],
            app(BuildAccountOverviewAction::class)->handle($customer->id),
        );
    }

    public function test_the_dashboard_renders_the_counts_and_status_pills(): void
    {
        $customer = $this->signIn(['name' => 'Asha Kulkarni']);
        $order = Order::factory()->delivered()->create(['user_id' => $customer->id]);
        Order::factory()->confirmed()->create(['user_id' => $customer->id]);
        $this->setSettings(['orders.status_label.delivered' => 'Delivered with love']);

        $this->get(route('account.dashboard'))
            ->assertOk()
            ->assertSee('Welcome back, Asha')
            ->assertSeeInOrder(['02', 'Total orders', '01', 'In progress', '00', 'Saved flowers'])
            ->assertSee('<span class="order-status delivered">Delivered with love</span>', false)
            ->assertSee(route('account.orders.show', $order->order_number));
    }

    public function test_the_orders_page_marks_status_with_the_prototype_pill(): void
    {
        $customer = $this->signIn();
        Order::factory()->awaitingConfirmation()->create(['user_id' => $customer->id]);

        $this->get(route('account.orders.index'))
            ->assertOk()
            ->assertSee('class="pill pending"', false)
            ->assertSee('Order history');
    }
}
