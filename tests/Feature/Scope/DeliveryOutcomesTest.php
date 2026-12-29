<?php

declare(strict_types=1);

namespace Tests\Feature\Scope;

use App\Support\Dates;
use Florex\Admin\Enums\AdminRole;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Delivery\Models\DeliveryStaff;
use Florex\Delivery\Models\ServicePincode;
use Florex\Delivery\Models\SlotBooking;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Models\DeliveryAttempt;
use Florex\Orders\Models\Order;
use Tests\Feature\Admin\AdminTestCase;

/**
 * Points 11 and 12: giving orders to delivery staff, proof of delivery, failed
 * deliveries, internal notes and the packing slip.
 */
class DeliveryOutcomesTest extends AdminTestCase
{
    public function test_only_an_available_active_person_can_be_given_an_order(): void
    {
        $order = $this->order(OrderStatus::Packed);
        $this->actingAs($this->admin(AdminRole::DeliveryManager), 'admin');

        foreach ([DeliveryStaff::factory()->inactive()->create(), DeliveryStaff::factory()->unavailable()->create()] as $person) {
            $this->post(route('admin.orders.assign-delivery', $order->order_number), ['delivery_staff_id' => $person->id])->assertSessionHasErrors();
        }
        $this->assertNull($order->fresh()?->delivery_staff_id);

        $person = DeliveryStaff::factory()->create();
        $this->post(route('admin.orders.assign-delivery', $order->order_number), ['delivery_staff_id' => $person->id])->assertSessionHasNoErrors();
        $this->assertSame($person->id, $order->fresh()?->delivery_staff_id);
        $this->assertSame(OrderStatus::DeliveryAssigned, $order->fresh()?->status);
    }

    public function test_reassigning_keeps_the_status_and_many_orders_go_to_one_person(): void
    {
        $orders = [$this->order(OrderStatus::Packed), $this->order(OrderStatus::Dispatched)];
        $person = DeliveryStaff::factory()->create();
        $this->actingAs($this->admin(), 'admin');

        $this->post(route('admin.delivery.deliveries.assign'), [
            'delivery_staff_id' => $person->id, 'orders' => array_column($orders, 'order_number'),
        ])->assertSessionHasNoErrors();

        $this->assertSame(OrderStatus::DeliveryAssigned, $orders[0]->fresh()?->status);
        $this->assertSame(OrderStatus::Dispatched, $orders[1]->fresh()?->status);
        $this->assertSame($person->id, $orders[1]->fresh()?->delivery_staff_id);
    }

    public function test_delivered_needs_a_name_and_a_possible_time(): void
    {
        $order = $this->order(OrderStatus::Dispatched, ['placed_at' => now()->subDays(2)]);
        $url = route('admin.orders.delivered', $order->order_number);
        $this->actingAs($this->admin(), 'admin');

        $this->post($url, ['received_by' => '', 'delivered_at' => now()->format('d-m-Y H:i')])->assertSessionHasErrors('received_by');
        $this->post($url, ['received_by' => 'Asha', 'delivered_at' => now()->addDay()->format('d-m-Y H:i')])->assertSessionHasErrors('delivered_at');
        $this->post($url, ['received_by' => 'Asha', 'delivered_at' => now()->subDays(5)->format('d-m-Y H:i')])->assertSessionHasErrors();
        $this->assertSame(OrderStatus::Dispatched, $order->fresh()?->status);

        $this->post($url, ['received_by' => 'Asha', 'delivered_at' => now()->format('d-m-Y H:i')])->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Delivered, $order->fresh()?->status);
        $this->get(route('admin.orders.show', $order->order_number))->assertOk()->assertSee('Asha');
    }

    public function test_a_failed_delivery_is_rescheduled_and_both_slot_counts_are_right(): void
    {
        ServicePincode::factory()->create(['pincode' => '422001']);
        $from = DeliverySlot::factory()->withCapacity(5)->create();
        $to = DeliverySlot::factory()->withCapacity(1)->create();
        $old = Dates::today();
        $new = Dates::today()->addDays(3);
        $order = $this->order(OrderStatus::Dispatched, ['delivery_date' => $old->format('Y-m-d'), 'delivery_slot_id' => $from->id, 'pincode' => '422001']);
        SlotBooking::query()->create(['date' => $old->format('Y-m-d'), 'delivery_slot_id' => $from->id, 'booked_count' => 1]);
        $this->actingAs($this->admin(), 'admin');

        $this->post(route('admin.orders.delivery-failed', $order->order_number), ['failure_reason' => ''])->assertSessionHasErrors('failure_reason');
        $this->post(route('admin.orders.delivery-failed', $order->order_number), ['failure_reason' => 'recipient_unavailable'])->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::DeliveryFailed, $order->fresh()?->status);
        $this->assertSame(1, DeliveryAttempt::query()->where('order_id', $order->id)->count());

        // Today is not bookable: the usual rules apply to a new date.
        $url = route('admin.orders.reschedule-delivery', $order->order_number);
        $this->post($url, ['delivery_date' => $old->format('d-m-Y'), 'delivery_slot_id' => $to->id])->assertSessionHasErrors();

        $this->post($url, ['delivery_date' => $new->format('d-m-Y'), 'delivery_slot_id' => $to->id])->assertSessionHasNoErrors();
        $this->assertSame($new->format('Y-m-d'), $order->fresh()?->delivery_date->format('Y-m-d'));
        $this->assertSame(0, $this->booked($from));
        $this->assertSame(1, $this->booked($to));

        // The slot is full now, so a second failed order is refused there.
        $second = $this->order(OrderStatus::DeliveryFailed, ['pincode' => '422001']);
        $this->post(route('admin.orders.reschedule-delivery', $second->order_number), ['delivery_date' => $new->format('d-m-Y'), 'delivery_slot_id' => $to->id])
            ->assertSessionHasErrors();
        $this->assertSame(1, $this->booked($to));
    }

    public function test_a_retry_is_for_the_same_day_only(): void
    {
        $today = $this->order(OrderStatus::DeliveryFailed, ['delivery_date' => Dates::today()->format('Y-m-d')]);
        $past = $this->order(OrderStatus::DeliveryFailed, ['delivery_date' => Dates::today()->subDay()->format('Y-m-d')]);
        $this->actingAs($this->admin(), 'admin');

        $this->post(route('admin.orders.retry-delivery', $today->order_number))->assertSessionHasNoErrors();
        $this->assertNotSame(OrderStatus::DeliveryFailed, $today->fresh()?->status);
        $this->post(route('admin.orders.retry-delivery', $past->order_number));
        $this->assertSame(OrderStatus::DeliveryFailed, $past->fresh()?->status);
    }

    public function test_notes_and_proof_stay_inside_and_the_packing_slip_has_no_prices(): void
    {
        $order = $this->order(OrderStatus::Packed, ['total_paise' => 123400]);
        $this->actingAs($this->admin(), 'admin');

        $this->post(route('admin.orders.notes.store', $order->order_number), ['internal_note' => ''])->assertSessionHasErrors('internal_note');
        $this->post(route('admin.orders.notes.store', $order->order_number), ['internal_note' => 'Difficult customer'])->assertSessionHasNoErrors();
        $this->get(route('admin.orders.show', $order->order_number))->assertSee('Difficult customer');
        $this->get(route('admin.orders.packing-slip', $order->order_number))->assertOk()
            ->assertSee($order->order_number)->assertDontSee('₹')->assertDontSee('1,234')->assertDontSee('Difficult customer');

        $this->actingAs($order->user)->get(route('account.orders.show', $order->order_number))->assertOk()->assertDontSee('Difficult customer');
    }

    public function test_deleting_staff_named_on_an_order_is_refused(): void
    {
        $used = DeliveryStaff::factory()->create();
        $free = DeliveryStaff::factory()->create();
        $order = $this->order(OrderStatus::Packed);
        $this->actingAs($this->admin(), 'admin');
        $this->post(route('admin.orders.assign-delivery', $order->order_number), ['delivery_staff_id' => $used->id]);

        $this->delete(route('admin.delivery.staff.destroy', $used))->assertSessionHasErrors();
        $this->delete(route('admin.delivery.staff.destroy', $free))->assertSessionHasNoErrors();
        $this->assertModelExists($used);
        $this->assertModelMissing($free);
    }

    public function test_the_delivery_manager_cannot_cancel_confirm_or_refund(): void
    {
        $order = $this->order(OrderStatus::Confirmed);
        $this->actingAs($this->admin(AdminRole::DeliveryManager), 'admin');

        $this->post(route('admin.orders.cancel', $order->order_number), ['reason' => 'No reason at all'])->assertForbidden();
        $this->post(route('admin.orders.confirm', $order->id))->assertForbidden();
        $this->post(route('admin.orders.refund-late-payment', $order->order_number))->assertForbidden();
        $this->get(route('admin.payments.index'))->assertForbidden();
        $this->get(route('admin.delivery.deliveries'))->assertOk();
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function order(OrderStatus $status, array $values = []): Order
    {
        $order = Order::factory()->confirmed()->create();
        $order->forceFill(['status' => $status, ...$values])->save();

        return $order;
    }

    private function booked(DeliverySlot $slot): int
    {
        return (int) SlotBooking::query()->where('delivery_slot_id', $slot->id)->sum('booked_count');
    }
}
