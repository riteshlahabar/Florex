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
use Florex\Payments\Models\Payment;
use Livewire\Livewire;

/**
 * The order actions live in popups: the dashboard's Confirm / Cancel, and the
 * three-dots menu on All orders and the order page (fulfilment, cancel).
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
        $dispatched = $this->order(OrderStatus::Dispatched, PaymentStatus::Paid);
        $delivered = Order::factory()->delivered()->create();

        Livewire::actingAs($this->admin(), 'admin')->test(OrdersTable::class)
            ->assertSeeHtml('aria-label="View order '.$delivered->order_number.'"')
            ->assertSeeHtml('aria-label="Actions for order '.$confirmed->order_number.'"')
            ->assertSeeHtml('aria-label="Actions for order '.$dispatched->order_number.'"')
            // Delivered and paid: it can still be closed.
            ->assertSeeHtml('aria-label="Actions for order '.$delivered->order_number.'"');

        $menu = fn (Order $order): array => array_column(array_merge(...OrderAdminMenu::for($order, $this->admin())), 'label');

        $this->assertSame(['Mark Processing', 'Cancel this order'], $menu($confirmed));
        $this->assertSame(['Assign delivery person', 'Mark Delivered', 'Delivery failed'], $menu($dispatched));
        $this->assertSame(['Mark Completed'], $menu($delivered));
    }

    public function test_an_old_cod_order_opens_with_its_label_and_offers_no_cash_action(): void
    {
        $admin = $this->admin();
        $menu = fn (Order $order): array => array_column(array_merge(...OrderAdminMenu::for($order, $admin)), 'label');

        // Still open when COD was removed: it can only be cancelled.
        $this->assertSame(['Cancel this order'], $menu($this->cod(OrderStatus::AwaitingConfirmation, PaymentStatus::Pending)));
        $this->assertSame(['Mark Completed'], $menu($this->cod(OrderStatus::Delivered, PaymentStatus::Pending)));
        $this->assertSame([], $menu($this->cod(OrderStatus::Cancelled, PaymentStatus::RefundPending)));

        $collected = $this->cod(OrderStatus::Delivered, PaymentStatus::Paid);
        Payment::factory()->verified()->create(['order_id' => $collected->id, 'method' => Payment::METHOD_CASH, 'razorpay_order_id' => null]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.orders.show', $collected->order_number))
            ->assertOk()
            ->assertSee('Cash on delivery')
            ->assertSee('Cash collected');
        $this->actingAs($admin, 'admin')
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('Cash on delivery')
            ->assertDontSee('order-cash-', false);
    }

    public function test_the_cash_routes_are_gone(): void
    {
        $order = $this->cod(OrderStatus::Delivered, PaymentStatus::Pending);

        foreach (['cash-collected', 'cash-refund'] as $action) {
            $this->actingAs($this->admin(), 'admin')->post("/admin/orders/{$order->order_number}/{$action}")->assertNotFound();
        }

        $this->assertSame(PaymentStatus::Pending, $order->fresh()?->payment_status);
    }

    public function test_the_menu_is_empty_without_the_abilities(): void
    {
        $order = Order::factory()->confirmed()->create();

        $this->assertSame([], OrderAdminMenu::for($order, null));
        $this->assertSame([], OrderAdminMenu::for($order, $this->admin(AdminRole::ContentEditor)));
    }

    public function test_cancel_needs_a_reason_and_then_cancels(): void
    {
        $order = $this->order(OrderStatus::Confirmed, PaymentStatus::Paid);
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

    public function test_the_order_page_shows_details_without_an_actions_menu(): void
    {
        $order = $this->order(OrderStatus::Confirmed, PaymentStatus::Paid);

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
        $order = $this->order(OrderStatus::Confirmed, PaymentStatus::Paid);
        $editor = $this->admin(AdminRole::ContentEditor);

        $this->actingAs($editor, 'admin')->post(route('admin.orders.cancel', $order->order_number), ['reason' => 'No.'])->assertForbidden();
        $this->actingAs($editor, 'admin')->post("/admin/orders/{$order->id}/confirm")->assertForbidden();

        $this->assertSame(OrderStatus::Confirmed, $order->fresh()?->status);
    }

    public function test_payment_status_is_its_own_column_filter_and_export(): void
    {
        $paid = Order::factory()->confirmed()->create();
        $pending = $this->order(OrderStatus::AwaitingConfirmation, PaymentStatus::Pending);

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

    public function test_a_paid_order_awaiting_confirmation_offers_confirm_and_cancel_in_the_menu(): void
    {
        $order = $this->order(OrderStatus::AwaitingConfirmation, PaymentStatus::Paid);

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
        $this->order(OrderStatus::Confirmed, PaymentStatus::Paid);

        $this->actingAs($this->admin(), 'admin')
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('Mark ')
            ->assertDontSee('data-bs-target="#order-confirm-modal"', false);
    }

    /** The popup reopens in the browser (order-actions.js), so this holds the order of its two lookups in place. */
    public function test_a_reopened_popup_looks_for_the_wrong_field_before_the_first_one(): void
    {
        $script = (string) preg_replace('/\s+/', ' ', (string) file_get_contents(public_path('admin/js/order-actions.js')));

        $this->assertStringContainsString("[data-invalid=\"true\"] select') || modal.querySelector('.modal-body textarea", $script);
    }

    private function order(OrderStatus $status, PaymentStatus $payment, PaymentMethod $method = PaymentMethod::Razorpay): Order
    {
        return Order::factory()->create([
            'payment_method' => $method,
            'status' => $status,
            'payment_status' => $payment,
        ]);
    }

    /** An order placed before cash on delivery was removed. */
    private function cod(OrderStatus $status, PaymentStatus $payment): Order
    {
        return $this->order($status, $payment, PaymentMethod::Cod);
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
