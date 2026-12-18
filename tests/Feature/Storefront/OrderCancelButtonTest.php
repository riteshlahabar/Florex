<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentMethod;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Models\Order;

/**
 * The order page offers "Cancel this order" only when the server would
 * accept it - the same rule CancelOrderAction enforces and the API's
 * `is_cancellable` reports (OrderCancellationPolicy).
 */
class OrderCancelButtonTest extends StorefrontTestCase
{
    public function test_a_paid_order_before_the_cutoff_shows_the_button(): void
    {
        $this->setSettings(['orders.cancellation_cutoff_hours' => '24']);
        $customer = $this->signIn();
        $order = Order::factory()->awaitingConfirmation()->create(['user_id' => $customer->id]);

        $this->get(route('account.orders.show', $order->order_number))
            ->assertOk()
            ->assertSee('Cancel this order');
    }

    public function test_an_unpaid_online_order_shows_no_button(): void
    {
        $this->setSettings(['orders.cancellation_cutoff_hours' => '24']);
        $customer = $this->signIn();
        $order = Order::factory()->create([
            'user_id' => $customer->id,
            'status' => OrderStatus::AwaitingConfirmation,
            'payment_method' => PaymentMethod::Razorpay,
            'payment_status' => PaymentStatus::Pending,
        ]);

        $this->get(route('account.orders.show', $order->order_number))
            ->assertOk()
            ->assertDontSee('Cancel this order');
    }

    public function test_an_order_past_the_cutoff_shows_no_button(): void
    {
        $this->setSettings(['orders.cancellation_cutoff_hours' => '100000']);
        $customer = $this->signIn();
        $order = Order::factory()->awaitingConfirmation()->create(['user_id' => $customer->id]);

        $this->get(route('account.orders.show', $order->order_number))
            ->assertOk()
            ->assertDontSee('Cancel this order');
    }
}
