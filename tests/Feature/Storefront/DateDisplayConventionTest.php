<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use App\Support\Dates;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Orders\Enums\OrderActorType;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Models\Order;
use Florex\Orders\Repositories\OrderStatusHistoryRepository;

/**
 * Dates and times on the storefront: `dd-mm-yyyy`, `dd-mm-yyyy HH:mm`, and the
 * IST wall clock the customer was shown when they booked.
 *
 * Worth its own suite because this project has been bitten twice by the same
 * 5h30m class of bug and both times the output looked plausible. `app.timezone`
 * is `Asia/Kolkata` and the MySQL connection timezone matches, so a datetime is
 * written and read back as the IST wall clock - the system is self-consistent,
 * and `CLAUDE.md`'s "store UTC, display IST" describes something the
 * application does not do (see `00-overview/conventions.md`). Converting before
 * storing is what breaks it: `->utc()` on an 18:00 IST value writes 12:30 into
 * a column that is read back as IST, with no error raised anywhere.
 *
 * These assert the **rendered page**, so they hold whichever way the open
 * storage decision goes: if storage ever moves to UTC, a renderer that forgets
 * to convert back fails here rather than quietly showing a customer the wrong
 * delivery slot.
 *
 * A delivery date is the sharpest case. It is a calendar date in IST, and a
 * date that shifts by a day is a bouquet on the wrong day - business rule 1 is
 * about dates, not instants.
 */
class DateDisplayConventionTest extends StorefrontTestCase
{
    public function test_a_delivery_date_renders_as_the_day_it_was_booked_for(): void
    {
        $customer = $this->signIn();

        // Midnight-adjacent on purpose: between 00:00 and 05:30 IST a UTC
        // reading of this date lands on the previous day, which is exactly how
        // a delivery date shifts without anything erroring.
        $order = Order::factory()->create([
            'user_id' => $customer->id,
            'status' => OrderStatus::AwaitingConfirmation,
            'payment_status' => PaymentStatus::Paid,
            'delivery_date' => '2026-12-05',
        ]);

        foreach ([
            route('account.orders.show', $order->order_number),
            route('order.success', $order->order_number),
        ] as $url) {
            $this->get($url)
                ->assertOk()
                // dd-mm-yyyy, and the fifth - not the fourth.
                ->assertSee('05-12-2026')
                ->assertDontSee('04-12-2026')
                // Never the ISO form the database holds.
                ->assertDontSee('2026-12-05');
        }
    }

    public function test_a_timeline_entry_renders_the_ist_wall_clock_in_dd_mm_yyyy_hh_mm(): void
    {
        $customer = $this->signIn();
        $order = Order::factory()->awaitingConfirmation()->create(['user_id' => $customer->id]);

        // An evening booking. If anything converts to UTC on the way in or
        // forgets to convert back on the way out, this reads 12:30.
        $at = Dates::ist('2026-12-05 18:00:00');

        $entry = app(OrderStatusHistoryRepository::class)->record(
            $order,
            OrderStatus::AwaitingConfirmation,
            OrderStatus::AwaitingConfirmation,
            'Payment received.',
            null,
            OrderActorType::System,
        );

        $entry->forceFill(['created_at' => $at])->save();

        $this->get(route('account.orders.show', $order->order_number))
            ->assertOk()
            ->assertSee('05-12-2026 18:00')
            ->assertDontSee('05-12-2026 12:30');
    }

    /**
     * The slot label is admin copy and must render verbatim - the times in it
     * are a string the client wrote, not a datetime to be reformatted.
     */
    public function test_the_delivery_slot_label_renders_as_the_admin_wrote_it(): void
    {
        $customer = $this->signIn();

        $slot = DeliverySlot::factory()->withCapacity(5)->create([
            'label' => 'Evening 6 PM - 9 PM',
        ]);

        $order = Order::factory()->create([
            'user_id' => $customer->id,
            'status' => OrderStatus::AwaitingConfirmation,
            'payment_status' => PaymentStatus::Paid,
            'delivery_slot_id' => $slot->id,
        ]);

        $this->get(route('order.success', $order->order_number))
            ->assertOk()
            ->assertSee('Evening 6 PM - 9 PM');
    }
}
