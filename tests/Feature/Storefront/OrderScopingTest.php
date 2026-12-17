<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Customers\Models\User;
use Florex\Orders\Enums\OrderActorType;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Models\Order;
use Florex\Orders\Repositories\OrderStatusHistoryRepository;

/**
 * IDOR on the order routes.
 *
 * Orders are addressed by `order_number`, which keeps a sequential primary key
 * out of the URL - but `FX10248` is still guessable, so the scoping is what
 * protects them, not the opacity of the identifier. These tests guess: they
 * ask for a real order number belonging to somebody else.
 *
 * Three surfaces take the number from the URL: the tracking page, the cancel
 * POST, and the order-success page. All three must answer 404 and leave the
 * order alone.
 */
class OrderScopingTest extends StorefrontTestCase
{
    public function test_another_customers_order_cannot_be_tracked(): void
    {
        $victim = $this->victimOrder();
        $this->signIn();

        $this->get(route('account.orders.show', $victim->order_number))->assertNotFound();
    }

    public function test_another_customers_order_success_page_cannot_be_read(): void
    {
        $victim = $this->victimOrder();
        $this->signIn();

        // The success page is the one route outside /account that takes an
        // order number, so it is the easiest to forget to scope.
        $this->get(route('order.success', $victim->order_number))->assertNotFound();
    }

    public function test_another_customers_order_cannot_be_cancelled(): void
    {
        $victim = $this->victimOrder();
        $this->signIn();

        $this->post(route('account.orders.cancel', $victim->order_number))->assertNotFound();

        // Both halves: the 404, and the order still standing in its own state.
        $fresh = Order::query()->find($victim->id);

        $this->assertNotNull($fresh);
        $this->assertSame(OrderStatus::AwaitingConfirmation, $fresh->status);
        $this->assertNull($fresh->cancelled_at);
    }

    public function test_an_order_number_that_does_not_exist_is_the_same_404(): void
    {
        $this->signIn();

        // Indistinguishable from someone else's order - a different answer
        // here would turn these routes into an order-number oracle.
        $this->get(route('account.orders.show', 'FX99999'))->assertNotFound();
        $this->get(route('order.success', 'FX99999'))->assertNotFound();
        $this->post(route('account.orders.cancel', 'FX99999'))->assertNotFound();
    }

    public function test_the_order_list_shows_only_the_signed_in_customers_orders(): void
    {
        $victim = $this->victimOrder();
        $customer = $this->signIn();
        $mine = Order::factory()->awaitingConfirmation()->create(['user_id' => $customer->id]);

        $this->get(route('account.orders.index'))
            ->assertOk()
            ->assertSee($mine->order_number)
            ->assertDontSee($victim->order_number);
    }

    public function test_the_account_dashboard_shows_only_the_signed_in_customers_orders(): void
    {
        $victim = $this->victimOrder();
        $customer = $this->signIn();
        $mine = Order::factory()->awaitingConfirmation()->create(['user_id' => $customer->id]);

        $this->get(route('account.dashboard'))
            ->assertOk()
            ->assertSee($mine->order_number)
            ->assertDontSee($victim->order_number);
    }

    public function test_a_customer_can_read_and_track_their_own_order(): void
    {
        // The counterpart to every 404 above: scoping that refuses everything
        // would pass all of them. This is what proves the routes still work.
        $customer = $this->signIn();
        $order = Order::factory()->awaitingConfirmation()->create(['user_id' => $customer->id]);

        $this->get(route('account.orders.show', $order->order_number))
            ->assertOk()
            ->assertSee('Order '.$order->order_number);

        $this->get(route('order.success', $order->order_number))
            ->assertOk()
            ->assertSee($order->order_number);
    }

    /**
     * The tracking timeline must not name whoever moved the order. A customer
     * has no business knowing which member of staff touched it.
     *
     * The repository now holds that line too - `timeline()` deliberately does
     * not load the actor, and `OrderStatusHistory::changedBy()` no longer
     * exists at all (`changed_by` is a customer id on a self-cancellation and
     * an `admin_users` id on a confirmation, so any single `belongsTo` was
     * wrong half the time; `actor()` resolves it through `changed_by_type`
     * instead). So this guard now asserts something the repository cannot
     * supply even by accident - which is the right place for it to be.
     *
     * It is kept rather than retired because it constrains the **view**: the
     * next person to add an actor line to this page has to call `actor()`
     * explicitly, and this is what tells them not to.
     *
     * The fixture still uses a customer whose id collides with the admin id
     * space, so the test would also catch a reintroduced `belongsTo(User)`
     * handing back a real person rather than null.
     */
    public function test_the_tracking_timeline_names_nobody_who_moved_the_order(): void
    {
        $customer = $this->signIn();
        $order = Order::factory()->awaitingConfirmation()->create(['user_id' => $customer->id]);

        // A customer who collides with the admin id space. Distinctive names,
        // so a match is unambiguous rather than a coincidence of words.
        $collidingCustomer = User::factory()->create(['name' => 'Zz-Colliding-Customer']);

        app(OrderStatusHistoryRepository::class)->record(
            $order,
            OrderStatus::AwaitingConfirmation,
            OrderStatus::AwaitingConfirmation,
            'Stock checked.',
            $collidingCustomer->id,
            OrderActorType::Admin,
        );

        $this->get(route('account.orders.show', $order->order_number))
            ->assertOk()
            // The note is the customer's business and does render.
            ->assertSee('Stock checked.')
            ->assertDontSee('Zz-Colliding-Customer');
    }

    /**
     * An order belonging to somebody who is not signed in.
     */
    private function victimOrder(): Order
    {
        return Order::factory()
            ->awaitingConfirmation()
            ->create(['user_id' => User::factory()]);
    }
}
