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
use Florex\Orders\Actions\RecordDeliveryAction;
use Florex\Orders\Actions\RejectOrderAction;
use Florex\Orders\Data\DeliveryProof;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Exceptions\IllegalStatusTransitionException;
use Florex\Orders\Models\Order;
use Florex\Payments\Enums\RefundStatus;
use Florex\Payments\Models\Payment;
use Florex\Payments\Models\Refund;
use Tests\Feature\DomainTestCase;
use Tests\Support\FakeRazorpay;

/**
 * Payment is verified server-side and confirms an online order automatically;
 * an order waiting in awaiting_confirmation is accepted or rejected by a human
 * at FLOREX, and a rejection asks for a refund. Order status and payment status
 * move independently.
 */
class OrderLifecycleTest extends DomainTestCase
{
    private AdminUser $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = AdminUser::factory()->manager()->create();
    }

    public function test_a_verified_payment_confirms_the_order_automatically(): void
    {
        $order = Order::factory()->create();

        $order = app(MarkOrderPaidAction::class)->handle($order);

        $this->assertSame(OrderStatus::Confirmed, $order->status);
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertNotNull($order->confirmed_at);
        $this->assertNull($order->confirmed_by);
    }

    public function test_paying_records_one_transition_on_the_timeline(): void
    {
        $order = app(MarkOrderPaidAction::class)->handle(Order::factory()->create());

        $statuses = $order->statusHistory()->orderBy('id')->pluck('to_status')->all();

        $this->assertSame([OrderStatus::Confirmed->value], $statuses);
    }

    public function test_marking_paid_twice_is_a_no_op(): void
    {
        $order = app(MarkOrderPaidAction::class)->handle(Order::factory()->create());
        $historyCount = $order->statusHistory()->count();

        $order = app(MarkOrderPaidAction::class)->handle($order);

        $this->assertSame(OrderStatus::Confirmed, $order->status);
        $this->assertSame($historyCount, $order->statusHistory()->count());
    }

    public function test_a_late_payment_never_revives_an_expired_order_and_is_flagged(): void
    {
        $order = Order::factory()->create(['status' => OrderStatus::Expired]);

        $order = app(MarkOrderPaidAction::class)->handle($order);

        // Money received is recorded; the order stays expired for an admin.
        $this->assertSame(OrderStatus::Expired, $order->status);
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertSame(
            MarkOrderPaidAction::LATE_PAYMENT_NOTE,
            $order->statusHistory()->latest('id')->firstOrFail()->note,
        );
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
        FakeRazorpay::install();
        $order = Order::factory()->awaitingConfirmation()->create(['total_paise' => 123400]);
        Payment::factory()->verified()->create([
            'order_id' => $order->id,
            'amount_paise' => 123400,
        ]);

        $order = app(RejectOrderAction::class)->handle($order, $this->admin->id, 'Out of stock.');

        $refund = Refund::query()->firstOrFail();

        $this->assertSame(123400, $refund->amount_paise->paise);
        $this->assertSame(RefundStatus::Pending, $refund->status);
        // Asked for, not yet returned - never "refunded" on the request alone.
        $this->assertSame(PaymentStatus::RefundPending, $order->payment_status);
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

    public function test_a_failed_payment_keeps_the_order_and_slot_for_a_retry(): void
    {
        $slot = DeliverySlot::factory()->withCapacity(3)->create();
        $order = Order::factory()->create(['delivery_slot_id' => $slot->id]);

        SlotBooking::query()->create([
            'date' => $order->delivery_date->format('Y-m-d'),
            'delivery_slot_id' => $slot->id,
            'booked_count' => 1,
        ]);

        $order = app(MarkPaymentFailedAction::class)->handle($order);

        $this->assertSame(OrderStatus::AwaitingConfirmation, $order->status);
        $this->assertSame(PaymentStatus::Failed, $order->payment_status);
        $this->assertSame(1, SlotBooking::query()->firstOrFail()->booked_count);
    }

    public function test_a_retry_after_a_failed_payment_confirms_the_order(): void
    {
        $order = app(MarkPaymentFailedAction::class)->handle(Order::factory()->create());

        $order = app(MarkOrderPaidAction::class)->handle($order);

        $this->assertSame(OrderStatus::Confirmed, $order->status);
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
    }

    public function test_fulfilment_advances_confirmed_to_delivered_in_order(): void
    {
        $order = Order::factory()->confirmed()->create();
        $action = app(AdvanceOrderStatusAction::class);

        $order = $action->handle($order, OrderStatus::Processing, $this->admin->id);
        $order = $action->handle($order, OrderStatus::Packed, $this->admin->id);
        $order = $action->handle($order, OrderStatus::Dispatched, $this->admin->id);
        $order = app(RecordDeliveryAction::class)->handle($order, new DeliveryProof('Asha', now()->toImmutable()), $this->admin->id);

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

        app(AdvanceOrderStatusAction::class)->handle($order, OrderStatus::Processing, $this->admin->id);
    }

    public function test_confirm_is_not_reachable_through_the_fulfilment_action(): void
    {
        $order = Order::factory()->awaitingConfirmation()->create();

        $this->expectException(IllegalStatusTransitionException::class);

        app(AdvanceOrderStatusAction::class)->handle($order, OrderStatus::Confirmed, $this->admin->id);
    }
}
