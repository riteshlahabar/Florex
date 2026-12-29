<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Orders;

use Florex\Customers\Models\User;
use Florex\Delivery\Models\SlotBooking;
use Florex\Orders\Models\Order;

/**
 * An order that waited while its customer's account was being deleted. SQLite
 * cannot run the two side by side, so the account is already deleted here; it
 * was found on MySQL, where the order went through with a name and address.
 */
class OrderOfDeletedAccountTest extends OrderTestCase
{
    public function test_an_order_is_refused_once_the_account_is_deleted(): void
    {
        [, $token] = $this->customerWithCart(79500);
        User::query()->toBase()->update(['deleted_at' => now()]);

        $this->asCustomer($token, 'POST', 'orders', $this->orderPayload(84500, ['payment_method' => 'razorpay']))
            ->assertUnauthorized();

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(0, (int) SlotBooking::query()->sum('booked_count'));
    }
}
