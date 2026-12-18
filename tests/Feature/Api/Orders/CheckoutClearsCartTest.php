<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Orders;

use Florex\Orders\Actions\PlaceOrderAction;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * One cart rule for both clients (FinalizeCheckoutAction): a placed order
 * empties the cart whatever the payment method, and a refused one keeps it.
 */
class CheckoutClearsCartTest extends OrderTestCase
{
    #[DataProvider('methods')]
    public function test_a_placed_order_empties_the_cart(string $method): void
    {
        $this->setSettings([PlaceOrderAction::COD_SETTING => '1']);
        [, $token] = $this->customerWithCart(79500);

        $this->asCustomer($token, 'POST', 'orders', $this->orderPayload(84500, ['payment_method' => $method]))
            ->assertCreated();

        $this->asCustomer($token, 'GET', 'cart')
            ->assertOk()
            ->assertJsonCount(0, 'data.items');
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function methods(): array
    {
        return ['online' => ['razorpay'], 'cash on delivery' => ['cod']];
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
