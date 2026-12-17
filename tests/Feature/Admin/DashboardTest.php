<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Support\Dates;
use Florex\Admin\Enums\AdminRole;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Delivery\Models\SlotBooking;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Models\Order;

class DashboardTest extends AdminTestCase
{
    public function test_sales_count_only_orders_that_kept_the_money(): void
    {
        $kept = $this->queuedOrder();
        $kept->forceFill(['placed_at' => now(), 'total_paise' => 120000])->save();

        $rejected = $this->queuedOrder();
        $rejected->forceFill([
            'placed_at' => now(),
            'status' => OrderStatus::Rejected,
            'payment_status' => PaymentStatus::RefundPending,
            'total_paise' => 99900,
        ])->save();

        // Placed online but not paid: not a sale, and not in the admin queue.
        $unpaid = $this->queuedOrder();
        $unpaid->forceFill(['placed_at' => now(), 'payment_status' => PaymentStatus::Pending, 'total_paise' => 70000])->save();

        $old = $this->queuedOrder();
        $old->forceFill(['placed_at' => now()->subDays(10), 'status' => OrderStatus::Delivered, 'total_paise' => 50000])->save();

        $this->actingAs($this->admin(), 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('today', ['count' => 1, 'total_paise' => 120000])
            ->assertViewHas('last30', ['count' => 2, 'total_paise' => 170000])
            ->assertViewHas('awaitingConfirmation', 1);
    }

    public function test_the_outlook_flags_a_slot_running_low(): void
    {
        $this->setSettings(['delivery.near_full_percent' => '80']);
        $slot = DeliverySlot::factory()->withCapacity(5)->create(['label' => 'Morning']);
        SlotBooking::query()->create(['date' => Dates::today()->addDay()->format('Y-m-d'), 'delivery_slot_id' => $slot->id, 'booked_count' => 4]);

        $this->actingAs($this->admin(), 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('4 / 5')
            ->assertSee('Nearly full');
    }

    public function test_operations_sees_no_review_or_message_numbers(): void
    {
        $this->actingAs($this->admin(AdminRole::Operations), 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewMissing('pendingReviews')
            ->assertViewMissing('newEnquiries')
            ->assertViewHas('outlook');

        $this->assertSame(0, Order::query()->count());
    }
}
