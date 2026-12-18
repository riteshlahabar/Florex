<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Admin\Enums\AdminRole;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentMethod;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Http\Livewire\Admin\OrdersTable;
use Florex\Orders\Models\Order;
use Florex\Orders\Support\OrderAdminMenu;
use Livewire\Livewire;

/**
 * The order actions live in popups: the dashboard's Confirm / Cancel, and the
 * three-dots menu on All orders and the order page (fulfilment, cancel, COD).
 * The routes, Form Requests and Actions behind them are unchanged.
 */
class OrderActionMenuTest extends AdminTestCase
{
    public function test_the_dashboard_confirm_and_cancel_buttons_open_one_shared_popup_each(): void
    {
        $order = $this->queuedOrder();

        $page = $this->actingAs($this->admin(), 'admin')->get('/admin/dashboard')->assertOk();

        $page->assertSee('Stock will be deducted')
            ->assertSee('data-bs-target="#order-confirm-modal"', false)
            ->assertSee('data-order-key="'.$order->id.'"', false)
            ->assertSee('data-bs-target="#order-cancel-modal"', false)
            ->assertSee('data-order-key="'.$order->order_number.'"', false);
        $this->assertSame(1, substr_count((string) $page->getContent(), 'id="order-confirm-modal"'));
        $this->assertSame(1, substr_count((string) $page->getContent(), 'id="order-cancel-modal"'));
        $this->assertSame(0, substr_count((string) $page->getContent(), 'order-reject-modal'));
    }

    public function test_the_popup_form_still_confirms_the_order(): void
    {
        $order = $this->queuedOrder();

        $this->actingAs($this->admin(), 'admin')
            ->post("/admin/orders/{$order->id}/confirm", $this->popup('order-confirm-modal', (string) $order->id, $order))
            ->assertSessionHasNoErrors();

        $this->assertSame(OrderStatus::Confirmed, $order->fresh()?->status);
    }

    public function test_a_dashboard_cancel_without_a_reason_reopens_its_popup_with_the_message(): void
    {
        $order = $this->queuedOrder();

        $this->actingAs($this->admin(), 'admin')
            ->from('/admin/dashboard')
            ->followingRedirects()
            ->post("/admin/orders/{$order->order_number}/cancel", $this->popup('order-cancel-modal', $order->order_number, $order, ['reason' => '']))
            ->assertOk()
            ->assertSee('Give the customer a reason for the cancellation.')
            ->assertSee('data-reopen="true"', false)
            ->assertSee('action="'.route('admin.orders.cancel', $order->order_number).'"', false);

        $this->assertSame(OrderStatus::AwaitingConfirmation, $order->fresh()?->status);
    }

    public function test_all_orders_rows_have_a_view_link_and_only_the_actions_their_state_allows(): void
    {
        $confirmed = Order::factory()->confirmed()->create();
        $cod = $this->cod(OrderStatus::Dispatched, PaymentStatus::Pending);
        $delivered = Order::factory()->delivered()->create();

        $table = Livewire::actingAs($this->admin(), 'admin')->test(OrdersTable::class)
            ->assertSeeHtml('aria-label="View order '.$delivered->order_number.'"')
            ->assertSeeHtml('aria-label="Actions for order '.$confirmed->order_number.'"')
            ->assertSeeHtml('aria-label="Actions for order '.$cod->order_number.'"')
            // Delivered and paid: nothing left to do, so no dots.
            ->assertDontSeeHtml('aria-label="Actions for order '.$delivered->order_number.'"');

        $menu = fn (Order $order): array => array_column(array_merge(...OrderAdminMenu::for($order, $this->admin())), 'label');

        $this->assertSame(['Mark Processing', 'Cancel this order'], $menu($confirmed));
        $this->assertSame(['Mark Delivered', 'Cash collected'], $menu($cod));
        $this->assertSame([], $menu($delivered));
        $table->assertSeeHtml('data-bs-target="#order-cash-collected-modal"');
    }

    public function test_the_menu_is_empty_without_the_abilities(): void
    {
        $order = Order::factory()->confirmed()->create();

        $this->assertSame([], OrderAdminMenu::for($order, null));
        $this->assertSame([], OrderAdminMenu::for($order, $this->admin(AdminRole::ContentEditor)));
    }

    public function test_cancel_needs_a_reason_and_then_cancels(): void
    {
        $order = $this->cod(OrderStatus::Confirmed, PaymentStatus::Pending);
        $admin = $this->admin();
        $url = route('admin.orders.cancel', $order->order_number);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.orders.index'))
            ->followingRedirects()
            ->post($url, $this->popup('order-cancel-modal', $order->order_number, $order, ['reason' => '']))
            ->assertSee('Give the customer a reason for the cancellation.')
            ->assertSee('data-reopen="true"', false);
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()?->status);

        $this->actingAs($admin, 'admin')
            ->post($url, $this->popup('order-cancel-modal', $order->order_number, $order, ['reason' => 'Out of stock today.']))
            ->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()?->status);
    }

    public function test_cod_cash_collected_and_refund_come_from_the_menu(): void
    {
        $order = $this->cod(OrderStatus::Delivered, PaymentStatus::Pending);
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.orders.cash-collected', $order->order_number), $this->popup('order-cash-collected-modal', $order->order_number, $order))
            ->assertSessionHasNoErrors();
        $this->assertSame(PaymentStatus::Paid, $order->fresh()?->payment_status);

        $refundPending = $this->cod(OrderStatus::Cancelled, PaymentStatus::RefundPending);
        $labels = array_column(array_merge(...OrderAdminMenu::for($refundPending, $admin)), 'label');
        $this->assertSame(['Record cash refund'], $labels);
    }

    public function test_the_order_page_shows_details_without_an_actions_menu(): void
    {
        $order = $this->cod(OrderStatus::Confirmed, PaymentStatus::Pending);

        // The owner wants the order actions only on the All orders list.
        $this->actingAs($this->admin(), 'admin')
            ->get(route('admin.orders.show', $order->order_number))
            ->assertOk()
            ->assertSee('Delivery address')
            ->assertSee('Payment')
            ->assertDontSee('aria-label="Actions for order '.$order->order_number.'"', false)
            ->assertDontSee('id="order-cancel-modal"', false)
            ->assertDontSee('<h5>Fulfilment</h5>', false);
    }

    public function test_roles_without_the_ability_are_refused(): void
    {
        $order = $this->cod(OrderStatus::Confirmed, PaymentStatus::Pending);
        $editor = $this->admin(AdminRole::ContentEditor);

        $this->actingAs($editor, 'admin')->post(route('admin.orders.cancel', $order->order_number), ['reason' => 'No.'])->assertForbidden();
        $this->actingAs($editor, 'admin')->post(route('admin.orders.cash-collected', $order->order_number))->assertForbidden();
        $this->actingAs($editor, 'admin')->post("/admin/orders/{$order->id}/confirm")->assertForbidden();

        $this->assertSame(OrderStatus::Confirmed, $order->fresh()?->status);
    }

    public function test_payment_status_is_its_own_column_filter_and_export(): void
    {
        $paid = Order::factory()->confirmed()->create();
        $pending = $this->cod(OrderStatus::Confirmed, PaymentStatus::Pending);

        Livewire::actingAs($this->admin(), 'admin')->test(OrdersTable::class)
            ->assertSeeInOrder(['Status', 'Payment status', 'Action'])
            ->assertSeeHtml('badge-light-success">Paid</span>')
            ->assertSeeHtml('badge-light-warning">Payment pending</span>')
            ->set('filters.payment', PaymentStatus::Paid->value)
            ->assertSee($paid->order_number)
            ->assertDontSee($pending->order_number);

        $download = Livewire::actingAs($this->admin(), 'admin')->test(OrdersTable::class)
            ->call('export', 'csv')
            ->assertFileDownloaded();
        $csv = (string) base64_decode((string) data_get($download->effects, 'download.content'), true);
        $this->assertStringContainsString('Payment status', $csv);
        $this->assertStringContainsString('Payment pending', $csv);
    }

    public function test_an_order_awaiting_confirmation_offers_confirm_and_cancel_in_the_menu(): void
    {
        $order = $this->cod(OrderStatus::AwaitingConfirmation, PaymentStatus::Pending);

        $this->actingAs($this->admin(), 'admin')
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('Confirm order')
            ->assertDontSee('data-bs-target="#order-reject-modal"', false)
            // The confirm popup is addressed by order id, not number.
            ->assertSee('data-bs-target="#order-confirm-modal"', false)
            ->assertSee('data-order-key="'.$order->id.'"', false)
            ->assertSee('id="order-confirm-modal"', false);

        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.orders.confirm', $order), $this->popup('order-confirm-modal', (string) $order->id, $order))
            ->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()?->status);
    }

    public function test_a_confirmed_order_offers_the_next_fulfilment_step_not_confirm(): void
    {
        $this->cod(OrderStatus::Confirmed, PaymentStatus::Pending);

        $this->actingAs($this->admin(), 'admin')
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('Mark ')
            ->assertDontSee('data-bs-target="#order-confirm-modal"', false);
    }

    private function cod(OrderStatus $status, PaymentStatus $payment): Order
    {
        return Order::factory()->create([
            'payment_method' => PaymentMethod::Cod,
            'status' => $status,
            'payment_status' => $payment,
        ]);
    }

    /**
     * What a popup posts besides its own fields: which popup, and for which order.
     *
     * @param  array<string, string>  $fields
     * @return array<string, string>
     */
    private function popup(string $modal, string $key, Order $order, array $fields = []): array
    {
        return ['_form' => $modal, '_order' => $key, '_number' => $order->order_number, ...$fields];
    }
}
