<?php

declare(strict_types=1);

namespace Tests\Feature\Orders;

use Florex\Admin\Models\AdminUser;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Models\Order;
use Tests\Feature\DomainTestCase;

/**
 * The admin order buttons validate through Form Requests: each field fails
 * with its own message.
 */
class AdminOrderActionRequestsTest extends DomainTestCase
{
    private AdminUser $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = AdminUser::factory()->manager()->create();
    }

    public function test_cancelling_needs_a_reason(): void
    {
        $order = $this->order(OrderStatus::Confirmed);

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.orders.cancel', $order->order_number), ['reason' => ''])
            ->assertSessionHasErrors(['reason' => 'Give the customer a reason for the cancellation.']);

        $this->assertSame(OrderStatus::Confirmed, $order->refresh()->status);
    }

    public function test_declining_a_cancellation_needs_a_reason(): void
    {
        $order = $this->order(OrderStatus::Processing);

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.orders.decline-cancellation', $order->order_number), [])
            ->assertSessionHasErrors(['decline_reason' => 'Tell the customer why the order goes ahead.']);
    }

    public function test_refunding_a_late_payment_needs_a_reason(): void
    {
        $order = $this->order(OrderStatus::Expired);

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.orders.refund-late-payment', $order->order_number), ['late_reason' => ''])
            ->assertSessionHasErrors(['late_reason' => 'Give a reason for the refund.']);
    }

    private function order(OrderStatus $status): Order
    {
        return Order::factory()->create([
            'status' => $status,
            'total_paise' => 84500,
        ]);
    }
}
