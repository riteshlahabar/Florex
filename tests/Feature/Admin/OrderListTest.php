<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Admin\Enums\AdminRole;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Orders\Actions\RejectOrderAction;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Http\Livewire\Admin\OrdersTable;
use Florex\Orders\Models\Order;
use Livewire\Livewire;

/**
 * The admin orders list and one order in detail.
 *
 * This closed the panel's last operational hole: the confirmation queue reads
 * only `awaiting_confirmation`, so an order **disappeared from the panel the
 * moment it was confirmed** and staff had no way to look up an order a customer
 * phoned about. Rule 5 makes confirmation a step, not an end state, and the
 * panel was reading it as the latter.
 *
 * So the first test here is the one that matters: a confirmed order is still
 * findable.
 */
class OrderListTest extends AdminTestCase
{
    public function test_a_confirmed_order_is_still_in_the_list(): void
    {
        $waiting = $this->queuedOrder();
        $confirmed = Order::factory()->confirmed()->create();
        $delivered = Order::factory()->delivered()->create();

        $this->actingAs($this->admin(), 'admin')
            ->get('/admin/orders')
            ->assertOk()
            // All three, whatever state they are in. The queue shows only the
            // first; this must not inherit that scope.
            ->assertSee($waiting->order_number)
            ->assertSee($confirmed->order_number)
            ->assertSee($delivered->order_number);
    }

    public function test_an_unpaid_online_order_reads_awaiting_payment_in_the_list_and_its_export(): void
    {
        $order = Order::factory()->create();
        $paid = $this->queuedOrder();
        $words = 'Order received - awaiting FLOREX confirmation';
        $this->actingAs($this->admin(), 'admin');

        $this->get('/admin/orders?q='.$order->order_number)
            ->assertOk()
            ->assertSee('<span class="badge badge-light-warning">Awaiting payment</span>', false)
            ->assertDontSee('<span class="badge badge-light-warning">'.$words.'</span>', false);
        $this->get('/admin/orders?q='.$paid->order_number)
            ->assertOk()
            ->assertSee('<span class="badge badge-light-warning">'.$words.'</span>', false);

        $csv = base64_decode((string) data_get(Livewire::test(OrdersTable::class)->call('export', 'csv')->effects, 'download.content'));
        $this->assertSame([1, 1], [substr_count($csv, 'Awaiting payment'), substr_count($csv, $words)]);
    }

    public function test_the_status_filter_is_the_admins_choice_not_a_baked_in_scope(): void
    {
        $waiting = $this->queuedOrder();
        $confirmed = Order::factory()->confirmed()->create();

        $this->actingAs($this->admin(), 'admin')
            ->get('/admin/orders?filters[status]='.OrderStatus::Confirmed->value)
            ->assertOk()
            ->assertSee($confirmed->order_number)
            ->assertDontSee($waiting->order_number);

        // Paired with the unfiltered read: a suite that only tested the filter
        // would pass against a list permanently scoped to one status, which is
        // the bug this screen exists to fix.
        $this->actingAs($this->admin(), 'admin')
            ->get('/admin/orders')
            ->assertOk()
            ->assertSee($waiting->order_number)
            ->assertSee($confirmed->order_number);
    }

    public function test_an_unknown_status_in_the_query_string_does_not_hide_everything(): void
    {
        $order = Order::factory()->confirmed()->create();

        // A hand-edited or stale query string must not silently empty the list -
        // staff would read that as "no orders".
        $this->actingAs($this->admin(), 'admin')
            ->get('/admin/orders?filters[status]=not-a-status')
            ->assertOk()
            ->assertSee($order->order_number);
    }

    public function test_an_order_can_be_found_by_number_phone_or_recipient(): void
    {
        $wanted = Order::factory()->confirmed()->create([
            'recipient_name' => 'Asha Kulkarni',
            'recipient_phone' => '9822001100',
        ]);
        $other = Order::factory()->confirmed()->create([
            'recipient_name' => 'Someone Else',
            'recipient_phone' => '9800000000',
        ]);

        $admin = $this->admin();

        foreach ([$wanted->order_number, '9822001100', 'Asha'] as $term) {
            $this->actingAs($admin, 'admin')
                ->get('/admin/orders?q='.urlencode($term))
                ->assertOk()
                ->assertSee($wanted->order_number)
                ->assertDontSee($other->order_number);
        }
    }

    public function test_an_empty_search_does_not_behave_as_a_filter(): void
    {
        $order = Order::factory()->confirmed()->create();

        // A blank `q` must be treated as absent, not as LIKE '%%' - which
        // matches everything and reads like a working filter until something
        // relies on it.
        $this->actingAs($this->admin(), 'admin')
            ->get('/admin/orders?q=')
            ->assertOk()
            ->assertSee($order->order_number);
    }

    public function test_the_detail_screen_shows_the_address_items_and_history(): void
    {
        $slot = DeliverySlot::factory()->withCapacity(5)->create(['label' => 'Morning']);
        $order = Order::factory()->confirmed()->create([
            'delivery_slot_id' => $slot->id,
            'recipient_name' => 'Asha Kulkarni',
            'full_address' => '12 Rose Villa, College Road',
            'special_instructions' => 'Ring the bell twice.',
        ]);

        $this->actingAs($this->admin(), 'admin')
            ->get("/admin/orders/{$order->order_number}")
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Asha Kulkarni')
            ->assertSee('12 Rose Villa, College Road')
            // The thing a florist actually needs off this screen.
            ->assertSee('Ring the bell twice.')
            ->assertSee('Morning');
    }

    public function test_the_detail_screen_shows_a_rejection_reason(): void
    {
        $order = $this->queuedOrder();
        $admin = $this->admin();

        // No screen rejects an order any more; older rejected orders keep the
        // reason the Action stored.
        app(RejectOrderAction::class)->handle($order, null, 'Roses sold out at market.');

        // The customer was told this, so staff must be able to see what was
        // said when the customer phones to ask.
        $this->actingAs($admin, 'admin')
            ->get("/admin/orders/{$order->order_number}")
            ->assertOk()
            ->assertSee('Roses sold out at market.');
    }

    public function test_an_unknown_order_number_is_a_404(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->get('/admin/orders/FX99999')
            ->assertNotFound();
    }

    public function test_only_legal_fulfilment_steps_are_offered(): void
    {
        $confirmed = Order::factory()->confirmed()->create();

        // Set explicitly rather than relying on the seeder, so this also
        // proves the button uses the admin-editable label rather than the raw
        // status value.
        $this->setSettings([
            'orders.status_label.processing' => 'Being prepared',
            'orders.status_label.packed' => 'Packed',
            'orders.status_label.dispatched' => 'Out for delivery',
            'orders.status_label.delivered' => 'Delivered',
        ]);

        $this->actingAs($this->admin(), 'admin')
            ->get('/admin/orders')
            ->assertOk()
            // Confirmed goes to processing, and nowhere else in fulfilment.
            ->assertSee('Mark Being prepared')
            ->assertDontSee('Mark Packed')
            ->assertDontSee('Mark Out for delivery')
            ->assertDontSee('Mark Delivered');
    }

    public function test_an_order_can_be_walked_through_fulfilment(): void
    {
        $order = Order::factory()->confirmed()->create();
        $admin = $this->admin();

        foreach ([OrderStatus::Processing, OrderStatus::QualityCheck, OrderStatus::Packed, OrderStatus::Dispatched] as $step) {
            $this->actingAs($admin, 'admin')
                ->post("/admin/orders/{$order->order_number}/advance", ['to' => $step->value])
                ->assertRedirect();

            $this->assertSame($step, $order->fresh()?->status);
        }

        // Delivered needs its proof, so the plain step is refused.
        $this->post("/admin/orders/{$order->order_number}/advance", ['to' => OrderStatus::Delivered->value]);
        $this->assertSame(OrderStatus::Dispatched, $order->fresh()?->status);

        $this->post(route('admin.orders.delivered', $order->order_number), ['received_by' => 'Asha', 'delivered_at' => now()->format('d-m-Y H:i')])
            ->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Delivered, $order->fresh()?->status);
        $this->assertNotNull($order->fresh()?->delivered_at);
    }

    public function test_a_non_fulfilment_status_cannot_be_posted_to_the_advance_form(): void
    {
        $order = $this->queuedOrder();

        // Confirming, rejecting and cancelling carry their own rules, their own
        // abilities and, for rejection, a refund. This form must not be a way
        // around any of that.
        $this->actingAs($this->admin(), 'admin')
            ->post("/admin/orders/{$order->order_number}/advance", [
                'to' => OrderStatus::Confirmed->value,
            ])
            ->assertSessionHasErrors('to');

        $this->assertSame(OrderStatus::AwaitingConfirmation, $order->fresh()?->status);
    }

    public function test_an_illegal_jump_is_refused_rather_than_crashing(): void
    {
        // Confirmed cannot go straight out - it has to be processed and packed first.
        $order = Order::factory()->confirmed()->create();

        $this->actingAs($this->admin(), 'admin')
            ->from("/admin/orders/{$order->order_number}")
            ->followingRedirects()
            ->post("/admin/orders/{$order->order_number}/advance", [
                'to' => OrderStatus::Dispatched->value,
            ])
            ->assertOk()
            ->assertSee('cannot be changed to');

        $this->assertSame(OrderStatus::Confirmed, $order->fresh()?->status);
    }

    public function test_reading_orders_needs_the_view_ability_and_fulfilling_needs_its_own(): void
    {
        $order = Order::factory()->confirmed()->create();
        $editor = $this->admin(AdminRole::ContentEditor);

        $this->actingAs($editor, 'admin')->get('/admin/orders')->assertForbidden();
        $this->actingAs($editor, 'admin')
            ->get("/admin/orders/{$order->order_number}")
            ->assertForbidden();
        $this->actingAs($editor, 'admin')
            ->post("/admin/orders/{$order->order_number}/advance", ['to' => OrderStatus::Processing->value])
            ->assertForbidden();

        $this->assertSame(OrderStatus::Confirmed, $order->fresh()?->status);
    }

    public function test_a_guest_cannot_read_or_fulfil_orders(): void
    {
        $order = Order::factory()->confirmed()->create();

        $this->get('/admin/orders')->assertRedirect(route('admin.login'));
        $this->get("/admin/orders/{$order->order_number}")->assertRedirect(route('admin.login'));
        $this->post("/admin/orders/{$order->order_number}/advance", ['to' => 'processing'])
            ->assertRedirect(route('admin.login'));

        $this->assertSame(OrderStatus::Confirmed, $order->fresh()?->status);
    }
}
