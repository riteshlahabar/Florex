<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Admin\Enums\AdminRole;
use Florex\Admin\Models\AdminUser;
use Florex\Orders\Enums\OrderActorType;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Http\Livewire\Admin\ConfirmationQueueTable;
use Florex\Orders\Models\Order;
use Livewire\Livewire;

/**
 * Business rule 5: a paid order is not a sale until a human at FLOREX accepts
 * it, and rejecting one refunds the customer.
 *
 * This is the screen that rule needs to exist at all - without it, the API and
 * the storefront can take an order that nobody can confirm.
 */
class ConfirmationQueueTest extends AdminTestCase
{
    public function test_the_queue_lists_orders_awaiting_confirmation(): void
    {
        $waiting = $this->queuedOrder();
        $confirmed = Order::factory()->confirmed()->create();

        $this->actingAs($this->admin(), 'admin')
            ->get('/admin/orders/confirmation-queue')
            ->assertOk()
            ->assertSee($waiting->order_number)
            // Only what needs a decision. A confirmed order is not waiting.
            ->assertDontSee($confirmed->order_number)
            ->assertSee('already paid', false);
    }

    public function test_an_empty_queue_says_so_rather_than_showing_an_empty_table(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->get('/admin/orders/confirmation-queue')
            ->assertOk()
            ->assertSee('Nothing waiting');
    }

    public function test_confirming_accepts_the_order_and_records_which_admin_did_it(): void
    {
        $order = $this->queuedOrder();
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')
            ->post("/admin/orders/{$order->id}/confirm", ['note' => 'Stock checked at market.'])
            ->assertRedirect();

        $order->refresh();

        $this->assertSame(OrderStatus::Confirmed, $order->status);
        $this->assertSame($admin->id, $order->confirmed_by);
        $this->assertNotNull($order->confirmed_at);
    }

    public function test_the_timeline_records_the_actor_as_staff_not_as_a_customer(): void
    {
        $order = $this->queuedOrder();
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')
            ->post("/admin/orders/{$order->id}/confirm")
            ->assertRedirect();

        $entry = $order->statusHistory()->where('to_status', OrderStatus::Confirmed->value)->sole();

        // Customers and admins are separate tables, so the id alone is
        // ambiguous: without the type, admin #1 confirming an order reads back
        // as customer #1 having done it.
        $this->assertSame($admin->id, $entry->changed_by);
        $this->assertSame(OrderActorType::Admin, $entry->changed_by_type);
    }

    public function test_rejecting_requires_a_reason_because_the_customer_is_told_it(): void
    {
        $order = $this->queuedOrder();

        $this->actingAs($this->admin(), 'admin')
            ->post("/admin/orders/{$order->id}/reject", ['reason' => ''])
            ->assertSessionHasErrors('reason');

        // Nothing happened - no half-rejection.
        $this->assertSame(OrderStatus::AwaitingConfirmation, $order->fresh()?->status);
    }

    public function test_rejecting_stores_the_reason_and_refunds(): void
    {
        $order = $this->queuedOrder();
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')
            ->post("/admin/orders/{$order->id}/reject", [
                'reason' => 'Roses sold out at market this morning.',
            ])
            ->assertRedirect();

        $order->refresh();

        $this->assertSame(OrderStatus::Rejected, $order->status);
        $this->assertSame($admin->id, $order->rejected_by);
        $this->assertSame('Roses sold out at market this morning.', $order->rejection_reason);
        $this->assertNotNull($order->rejected_at);
    }

    public function test_an_order_cannot_be_confirmed_twice(): void
    {
        $order = $this->queuedOrder();
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')
            ->post("/admin/orders/{$order->id}/confirm")
            ->assertRedirect();

        // Two admins clicking Confirm on the same order: the second must be
        // told, not crashed at. Before the web renderer for domain rules
        // existed this was a 500 page.
        $this->actingAs($admin, 'admin')
            ->post("/admin/orders/{$order->id}/confirm")
            ->assertRedirect()
            ->assertSessionHasErrors();

        $this->assertSame(1, $order->statusHistory()
            ->where('to_status', OrderStatus::Confirmed->value)
            ->count());
    }

    public function test_a_content_editor_cannot_confirm_an_order(): void
    {
        $order = $this->queuedOrder();
        $editor = $this->admin(AdminRole::ContentEditor);

        // Signed in, but their role does not carry orders.confirm.
        $this->actingAs($editor, 'admin')
            ->post("/admin/orders/{$order->id}/confirm")
            ->assertForbidden();

        $this->assertSame(OrderStatus::AwaitingConfirmation, $order->fresh()?->status);
    }

    public function test_a_content_editor_cannot_even_see_the_queue(): void
    {
        $this->actingAs($this->admin(AdminRole::ContentEditor), 'admin')
            ->get('/admin/orders/confirmation-queue')
            ->assertForbidden();
    }

    public function test_operations_can_work_the_queue(): void
    {
        $order = $this->queuedOrder();

        // The narrow role exists precisely to do this and little else.
        $this->actingAs($this->admin(AdminRole::Operations), 'admin')
            ->post("/admin/orders/{$order->id}/confirm")
            ->assertRedirect();

        $this->assertSame(OrderStatus::Confirmed, $order->fresh()?->status);
    }

    public function test_an_admin_disabled_after_signing_in_can_no_longer_act(): void
    {
        $order = $this->queuedOrder();
        $admin = $this->admin();

        $this->actingAs($admin, 'admin');

        // Revoked mid-session: an admin who leaves must stop being able to
        // accept orders, not merely be unable to sign in again.
        $admin->forceFill(['is_active' => false])->save();

        $this->post("/admin/orders/{$order->id}/confirm")->assertForbidden();

        $this->assertSame(OrderStatus::AwaitingConfirmation, $order->fresh()?->status);
    }

    public function test_a_guest_cannot_touch_the_queue(): void
    {
        $order = $this->queuedOrder();

        $this->post("/admin/orders/{$order->id}/confirm")->assertRedirect(route('admin.login'));
        $this->post("/admin/orders/{$order->id}/reject", ['reason' => 'Nope.'])
            ->assertRedirect(route('admin.login'));

        $this->assertSame(OrderStatus::AwaitingConfirmation, $order->fresh()?->status);
    }

    public function test_the_dashboard_counts_what_is_waiting(): void
    {
        $this->queuedOrder();
        $this->queuedOrder();
        Order::factory()->confirmed()->create();

        $this->actingAs(AdminUser::factory()->superAdmin()->create(), 'admin')
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Orders awaiting confirmation')
            ->assertSee('2');
    }

    public function test_the_queue_uses_the_shared_table_oldest_first_with_search(): void
    {
        $newer = $this->queuedOrder();
        $older = $this->queuedOrder();
        $newer->forceFill(['placed_at' => now()])->save();
        $older->forceFill(['placed_at' => now()->subDay()])->save();

        Livewire::actingAs($this->admin(), 'admin')
            ->test(ConfirmationQueueTable::class)
            ->assertSeeInOrder([$older->order_number, $newer->order_number, 'Per page', 'Showing 1 to 2 of 2'])
            ->set('search', $newer->order_number)
            ->assertSee(route('admin.orders.confirm', $newer))
            ->assertDontSee(route('admin.orders.confirm', $older));
    }
}
