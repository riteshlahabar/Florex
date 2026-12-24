<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Orders;

/**
 * One cart rule for both clients (FinalizeCheckoutAction): a placed order
 * empties the cart, and a refused one keeps it.
 */
class CheckoutClearsCartTest extends OrderTestCase
{
    public function test_a_placed_order_empties_the_cart(): void
    {
        [, $token] = $this->customerWithCart(79500);

        $this->asCustomer($token, 'POST', 'orders', $this->orderPayload(84500, ['payment_method' => 'razorpay']))
            ->assertCreated();

        $this->asCustomer($token, 'GET', 'cart')
            ->assertOk()
            ->assertJsonCount(0, 'data.items');
    }

    public function test_a_refused_order_keeps_the_cart(): void
    {
        [, $token] = $this->customerWithCart(79500);

        $this->asCustomer($token, 'POST', 'orders', $this->orderPayload(1))
            ->assertStatus(409);

        $this->asCustomer($token, 'GET', 'cart')
            ->assertOk()
            ->assertJsonCount(1, 'data.items');
    }
}
