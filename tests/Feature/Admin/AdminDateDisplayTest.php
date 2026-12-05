<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Catalog\Enums\ReviewStatus;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\Review;
use Florex\Customers\Models\User;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Orders\Models\Order;
use Illuminate\Support\Carbon;

/**
 * Dates as staff read them: `dd-mm-yyyy` in IST, on the admin screens.
 *
 * The storefront has an equivalent guard. This is the admin half, and the stake
 * here is operational rather than cosmetic: the confirmation queue is what
 * someone reads before deciding to accept an order, so a delivery date shown a
 * day out means flowers prepared for the wrong day. Nothing would error.
 *
 * Every date here is deliberately **midnight-adjacent**, because that is the
 * only window where the 5h30m class shows up: between 00:00 and 05:30 IST, a
 * UTC reading of the same instant lands on the previous calendar day.
 */
class AdminDateDisplayTest extends AdminTestCase
{
    public function test_the_confirmation_queue_shows_the_delivery_date_in_ist(): void
    {
        $order = $this->queuedOrderFor('2026-12-05', '2026-12-05 00:30:00');

        $response = $this->actingAs($this->admin(), 'admin')
            ->get('/admin/orders/confirmation-queue')
            ->assertOk();

        $response->assertSee('05-12-2026')
            // The previous day, which is what a UTC reading of 00:30 IST gives.
            ->assertDontSee('04-12-2026')
            // And not the machine form.
            ->assertDontSee('2026-12-05', false);

        $this->assertSame('2026-12-05', $order->fresh()?->delivery_date->format('Y-m-d'));
    }

    public function test_the_queue_shows_the_placed_time_in_ist_not_shifted(): void
    {
        $this->queuedOrderFor('2026-12-10', '2026-12-05 18:00:00');

        $this->actingAs($this->admin(), 'admin')
            ->get('/admin/orders/confirmation-queue')
            ->assertOk()
            ->assertSee('05-12-2026 18:00')
            // 18:00 IST read as UTC is 12:30 - the exact shape of the bug that
            // shipped in the phase 5 delivery reminder.
            ->assertDontSee('12:30');
    }

    public function test_the_moderation_queue_shows_the_review_date_in_ist(): void
    {
        $review = new Review;
        $review->forceFill([
            'product_id' => Product::factory()->create()->id,
            'user_id' => User::factory()->create()->id,
            'rating' => 5,
            'body' => 'Written just after midnight.',
            'status' => ReviewStatus::Pending,
        ])->save();

        // Written at 00:15 IST: a UTC reading would date it the day before.
        $review->forceFill(['created_at' => Carbon::parse('2026-12-05 00:15:00')])->save();

        $this->actingAs($this->admin(), 'admin')
            ->get('/admin/reviews')
            ->assertOk()
            ->assertSee('05-12-2026')
            ->assertDontSee('04-12-2026');
    }

    public function test_the_slot_label_is_admin_copy_and_is_not_reformatted(): void
    {
        $slot = DeliverySlot::factory()->withCapacity(5)->create(['label' => '9 AM - 12 noon']);

        Order::factory()->awaitingConfirmation()->create([
            'delivery_slot_id' => $slot->id,
            'delivery_date' => '2026-12-05',
        ]);

        // The times inside a slot label are a string an admin typed, not a
        // datetime - rendering must leave it alone.
        $this->actingAs($this->admin(), 'admin')
            ->get('/admin/orders/confirmation-queue')
            ->assertOk()
            ->assertSee('9 AM - 12 noon');
    }

    private function queuedOrderFor(string $deliveryDate, string $placedAt): Order
    {
        $slot = DeliverySlot::factory()->withCapacity(5)->create();

        $order = Order::factory()->awaitingConfirmation()->create([
            'delivery_slot_id' => $slot->id,
            'delivery_date' => $deliveryDate,
        ]);

        $order->forceFill(['placed_at' => Carbon::parse($placedAt)])->save();

        return $order->refresh();
    }
}
