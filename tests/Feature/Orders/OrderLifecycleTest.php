<?php

declare(strict_types=1);

namespace Tests\Feature\Orders;

use Florex\Admin\Models\AdminUser;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Delivery\Models\SlotBooking;
use Florex\Orders\Actions\AdvanceOrderStatusAction;
use Florex\Orders\Actions\ConfirmOrderAction;
use Florex\Orders\Actions\MarkOrderPaidAction;
use Florex\Orders\Actions\MarkPaymentFailedAction;
use Florex\Orders\Actions\RejectOrderAction;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Exceptions\IllegalStatusTransitionException;
use Florex\Orders\Models\Order;
use Florex\Payments\Enums\RefundStatus;
use Florex\Payments\Models\Payment;
use Florex\Payments\Models\Refund;
use Tests\Feature\DomainTestCase;

/**
 * Business rules 3 and 5: payment is verified server-side, and a paid order is
 * still not a confirmed sale - it waits in awaiting_confirmation until a human
 * at FLOREX accepts or rejects it, and a rejection refunds.
 */
class OrderLifecycleTest extends DomainTestCase
{
    private AdminUser $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = AdminUser::factory()->manager()->create();
    }

    public function test_a_verified_payment_moves_the_order_to_awaiting_confirmation(): void
    {
        $order = Order::factory()->create();

        $order = app(MarkOrderPaidAction::class)->handle($order);

        $this->assertSame(OrderStatus::AwaitingConfirmation, $order->status);
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
    }

    public function test_paying_records_both_transitions_on_the_timeline(): void
    {
        $order = app(MarkOrderPaidAction::class)->handle(Order::factory()->create());

        $statuses = $order->statusHistory()->orderBy('id')->pluck('to_status')->all();

        $this->assertSame([OrderStatus::Paid, OrderStatus::AwaitingConfirmation], $statuses);
    }

    public function test_marking_paid_twice_is_a_no_op(): void
    {
        $order = app(MarkOrderPaidAction::class)->handle(Order::factory()->create());
        $historyCount = $order->statusHistory()->count();

        $order = app(MarkOrderPaidAction::class)->handle($order);

        $this->assertSame(OrderStatus::AwaitingConfirmation, $order->status);
        $this->assertSame($historyCount, $order->statusHistory()->count());
    }

    public function test_confirming_stamps_who_confirmed_it_and_when(): void
    {
        $order = Order::factory()->awaitingConfirmation()->create();

        $order = app(ConfirmOrderAction::class)->handle($order, $this->admin->id);

        $this->assertSame(OrderStatus::Confirmed, $order->status);
        $this->assertNotNull($order->confirmed_at);
        $this->assertSame($this->admin->id, $order->confirmed_by);
    }

    public function test_rejecting_stores_the_reason_the_customer_is_told(): void
    {
        $order = Order::factory()->awaitingConfirmation()->create();

        $order = app(RejectOrderAction::class)->handle($order, $this->admin->id, 'Roses sold out at market.');

        $this->assertSame(OrderStatus::Rejected, $order->status);
        $this->assertSame('Roses sold out at market.', $order->rejection_reason);
        $this->assertNotNull($order->rejected_at);
        $this->assertSame($this->admin->id, $order->rejected_by);
    }

    public function test_rejecting_a_paid_order_raises_a_refund_for_the_amount_paid(): void
    {
        $order = Order::factory()->awaitingConfirmation()->create(['total_paise' => 123400]);
        Payment::factory()->verified()->create([
            'order_id' => $order->id,
            'amount_paise' => 123400,
        ]);

        $order = app(RejectOrderAction::class)->handle($order, $this->admin->id, 'Out of stock.');

        $refund = Refund::query()->firstOrFail();

        $this->assertSame(123400, $refund->amount_paise->paise);
        $this->assertSame(RefundStatus::Pending, $refund->status);
        $this->assertSame(PaymentStatus::Refunded, $order->payment_status);
    }

    public function test_rejecting_releases_the_delivery_slot(): void
    {
        $slot = $this->slot(capacity: 2);
        $order = Order::factory()->awaitingConfirmation()->create(['delivery_slot_id' => $slot->id]);

        SlotBooking::query()->create([
            'date' => $order->delivery_date->format('Y-m-d'),
            'delivery_slot_id' => $slot->id,
            'booked_count' => 1,
        ]);

        app(RejectOrderAction::class)->handle($order, $this->admin->id, 'Out of stock.');

        $this->assertSame(0, SlotBooking::query()->firstOrFail()->booked_count);
    }

    public function test_an_unpaid_rejection_raises_no_refund(): void
    {
        $order = Order::factory()->awaitingConfirmation()->create();

        app(RejectOrderAction::class)->handle($order, $this->admin->id, 'Cannot fulfil.');

        $this->assertSame(0, Refund::query()->count());
    }

    public function test_an_unverified_payment_is_not_refundable(): void
    {
        $order = Order::factory()->awaitingConfirmation()->create();
        Payment::factory()->create(['order_id' => $order->id]);

        app(RejectOrderAction::class)->handle($order, $this->admin->id, 'Cannot fulfil.');

        $this->assertSame(0, Refund::query()->count());
    }

    public function test_a_failed_payment_gives_the_slot_back(): void
    {
        $slot = DeliverySlot::factory()->withCapacity(3)->create();
        $order = Order::factory()->create(['delivery_slot_id' => $slot->id]);

        SlotBooking::query()->create([
            'date' => $order->delivery_date->format('Y-m-d'),
            'delivery_slot_id' => $slot->id,
            'booked_count' => 1,
        ]);

        $order = app(MarkPaymentFailedAction::class)->handle($order);

        $this->assertSame(OrderStatus::PaymentFailed, $order->status);
        $this->assertSame(0, SlotBooking::query()->firstOrFail()->booked_count);
    }

    public function test_fulfilment_advances_confirmed_to_delivered_in_order(): void
    {
        $order = Order::factory()->confirmed()->create();
        $action = app(AdvanceOrderStatusAction::class);

        $order = $action->handle($order, OrderStatus::Preparing, $this->admin->id);
        $order = $action->handle($order, OrderStatus::OutForDelivery, $this->admin->id);
        $order = $action->handle($order, OrderStatus::Delivered, $this->admin->id);

        $this->assertSame(OrderStatus::Delivered, $order->status);
        $this->assertNotNull($order->delivered_at);
    }

    public function test_skipping_a_fulfilment_step_is_refused(): void
    {
        $order = Order::factory()->confirmed()->create();

        $this->expectException(IllegalStatusTransitionException::class);

        app(AdvanceOrderStatusAction::class)->handle($order, OrderStatus::Delivered, $this->admin->id);
    }

    public function test_an_unpaid_order_cannot_be_confirmed(): void
    {
        $order = Order::factory()->create();

        $this->expectException(IllegalStatusTransitionException::class);

        app(ConfirmOrderAction::class)->handle($order, $this->admin->id);
    }

    public function test_a_delivered_order_cannot_be_advanced_further(): void
    {
        $order = Order::factory()->create(['status' => OrderStatus::Delivered]);

        $this->expectException(IllegalStatusTransitionException::class);

        app(AdvanceOrderStatusAction::class)->handle($order, OrderStatus::Preparing, $this->admin->id);
    }

    public function test_confirm_is_not_reachable_through_the_fulfilment_action(): void
    {
        $order = Order::factory()->awaitingConfirmation()->create();

        $this->expectException(IllegalStatusTransitionException::class);

        app(AdvanceOrderStatusAction::class)->handle($order, OrderStatus::Confirmed, $this->admin->id);
    }
}
