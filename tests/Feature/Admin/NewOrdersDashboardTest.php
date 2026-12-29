<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Admin\Enums\AdminRole;
use Florex\Orders\Actions\MarkOrderPaidAction;
use Florex\Orders\Enums\OrderActorType;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentMethod;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Models\Order;

/**
 * Business rule 5 on the dashboard: the New orders card lists the paid orders
 * nobody has started. Its payment confirms an order, so staff mark it
 * processing or cancel it, and it leaves the card. Every order stays on All
 * orders. The old confirmation queue and its Reject are gone.
 */
class NewOrdersDashboardTest extends AdminTestCase
{
    public function test_the_confirmation_queue_is_gone(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')->get('/admin/orders/confirmation-queue')->assertNotFound();
        $this->actingAs($admin, 'admin')->get(route('admin.dashboard'))->assertOk()->assertDontSee('Confirmation queue');

        $order = $this->queuedOrder();
        $this->actingAs($admin, 'admin')->post("/admin/orders/{$order->id}/reject", ['reason' => 'No.'])->assertNotFound();
        $this->assertSame(OrderStatus::AwaitingConfirmation, $order->fresh()?->status);
    }

    public function test_the_dashboard_lists_paid_orders_newest_first_with_both_decisions(): void
    {
        $older = $this->queuedOrder();
        $older->forceFill(['placed_at' => now()->subHour()])->save();
        $newer = $this->paidOrder();
        $started = Order::factory()->create(['status' => OrderStatus::Processing, 'payment_status' => PaymentStatus::Paid]);

        $this->actingAs($this->admin(), 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('New orders')
            ->assertSeeInOrder([$newer->order_number, $older->order_number])
            ->assertDontSee($started->order_number)
            ->assertSee('data-bs-target="#order-confirm-modal"', false)
            ->assertSee('data-bs-target="#order-cancel-modal"', false)
            ->assertSeeInOrder(['data-bs-target="#order-advance-modal"', 'data-order-key="'.$newer->order_number.'"', 'data-to="processing"'], false)
            ->assertSee('id="order-advance-modal"', false)
            ->assertSee('id="order-confirm-modal"', false)
            ->assertSee('id="order-cancel-modal"', false)
            ->assertDontSee('Cash')
            ->assertSee(route('admin.orders.index', ['filters' => ['status' => 'confirmed']]), false)
            ->assertViewHas('newOrdersCount', 2);
    }

    public function test_a_verified_payment_puts_the_order_on_the_card_until_it_is_started(): void
    {
        $order = $this->paidOrder();
        $admin = $this->admin();
        $row = 'data-order-number="'.$order->order_number.'"';

        $this->assertSame(OrderStatus::Confirmed, $order->status);
        $this->actingAs($admin, 'admin')->get(route('admin.dashboard'))->assertSee($row, false)
            ->assertSee('1 new paid order');

        $this->actingAs($admin, 'admin')
            ->from(route('admin.dashboard'))
            ->post(route('admin.orders.advance', $order->order_number), ['to' => 'processing'])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHasNoErrors();

        $this->assertSame(OrderStatus::Processing, $order->fresh()?->status);
        $this->actingAs($admin, 'admin')->get(route('admin.dashboard'))->assertDontSee($row, false)->assertSee('No new orders');
    }

    public function test_an_old_unpaid_cod_order_is_not_a_new_order_and_cannot_be_confirmed(): void
    {
        $cod = Order::factory()->create(['payment_method' => PaymentMethod::Cod]);
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')->get(route('admin.dashboard'))->assertOk()->assertDontSee($cod->order_number);
        $this->actingAs($admin, 'admin')->post(route('admin.orders.confirm', $cod->id))->assertSessionHasErrors();

        $this->assertSame(OrderStatus::AwaitingConfirmation, $cod->fresh()?->status);
    }

    public function test_an_unpaid_online_order_is_not_listed(): void
    {
        $unpaid = Order::factory()->create(['payment_method' => PaymentMethod::Razorpay, 'payment_status' => PaymentStatus::Pending]);

        $this->actingAs($this->admin(), 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee($unpaid->order_number)
            ->assertSee('No new orders');
    }

    public function test_confirming_an_order_paid_before_payments_confirmed_orders(): void
    {
        $order = $this->queuedOrder();
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.dashboard'))
            ->post(route('admin.orders.confirm', $order->id), ['note' => 'Stock checked at market.'])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('status', "Order {$order->order_number} confirmed.");

        $order->refresh();
        $this->assertSame(OrderStatus::Confirmed, $order->status);
        $this->assertSame($admin->id, $order->confirmed_by);

        $entry = $order->statusHistory()->where('to_status', OrderStatus::Confirmed->value)->sole();
        $this->assertSame(OrderActorType::Admin, $entry->changed_by_type);

        // Still to be started, so it stays on the card - to start now, not to confirm.
        $this->actingAs($admin, 'admin')->get(route('admin.dashboard'))
            ->assertSee('data-order-number="'.$order->order_number.'"', false)
            ->assertDontSee('data-bs-target="#order-confirm-modal"', false);
        $this->actingAs($admin, 'admin')->get(route('admin.orders.index'))->assertSee($order->order_number)->assertSee('Confirmed');
    }

    public function test_an_order_cannot_be_confirmed_twice(): void
    {
        $order = $this->queuedOrder();

        $this->actingAs($this->admin(), 'admin')->post(route('admin.orders.confirm', $order->id))->assertRedirect();
        $this->actingAs($this->admin(), 'admin')->post(route('admin.orders.confirm', $order->id))
            ->assertRedirect()
            ->assertSessionHasErrors();

        $this->assertSame(1, $order->statusHistory()->where('to_status', OrderStatus::Confirmed->value)->count());
    }

    public function test_cancelling_needs_a_reason_then_removes_it_from_the_dashboard(): void
    {
        $order = $this->paidOrder();
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.dashboard'))
            ->post(route('admin.orders.cancel', $order->order_number), ['reason' => ''])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHasErrors('reason');
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()?->status);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.dashboard'))
            ->post(route('admin.orders.cancel', $order->order_number), ['reason' => 'Roses sold out at market.'])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('status');

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()?->status);
        $this->actingAs($admin, 'admin')->get(route('admin.dashboard'))->assertDontSee('data-order-number="'.$order->order_number.'"', false);
    }

    public function test_roles_without_the_ability_cannot_decide(): void
    {
        $order = $this->queuedOrder();
        $editor = $this->admin(AdminRole::ContentEditor);

        // The dashboard is an orders screen: a content editor never reaches it.
        $this->actingAs($editor, 'admin')->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($editor, 'admin')->post(route('admin.orders.confirm', $order->id))->assertForbidden();
        $this->actingAs($editor, 'admin')->post(route('admin.orders.cancel', $order->order_number), ['reason' => 'x'])->assertForbidden();

        $this->assertSame(OrderStatus::AwaitingConfirmation, $order->fresh()?->status);
    }

    public function test_operations_can_decide_from_the_dashboard(): void
    {
        $order = $this->queuedOrder();
        $operations = $this->admin(AdminRole::Operations);

        $this->actingAs($operations, 'admin')->get(route('admin.dashboard'))
            ->assertSee($order->order_number)
            ->assertSee('data-bs-target="#order-confirm-modal"', false);

        $this->actingAs($operations, 'admin')->post(route('admin.orders.confirm', $order->id))->assertRedirect();
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()?->status);
    }

    public function test_an_admin_disabled_after_signing_in_can_no_longer_act(): void
    {
        $order = $this->queuedOrder();
        $admin = $this->admin();
        $this->actingAs($admin, 'admin');

        $admin->forceFill(['is_active' => false])->save();

        $this->post(route('admin.orders.confirm', $order->id))->assertRedirect(route('admin.login'));
        $this->assertGuest('admin');
        $this->assertSame(OrderStatus::AwaitingConfirmation, $order->fresh()?->status);
    }

    public function test_a_guest_is_sent_to_sign_in(): void
    {
        $order = $this->queuedOrder();

        $this->post(route('admin.orders.confirm', $order->id))->assertRedirect(route('admin.login'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->assertSame(OrderStatus::AwaitingConfirmation, $order->fresh()?->status);
    }

    /** Placed online and paid: the payment confirmed it. */
    private function paidOrder(): Order
    {
        return app(MarkOrderPaidAction::class)->handle(Order::factory()->create());
    }
}
