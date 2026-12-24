<?php

declare(strict_types=1);

namespace Tests\Feature\Orders;

use Florex\Admin\Models\AdminUser;
use Florex\Orders\Actions\CancelOrderAction;
use Florex\Orders\Actions\ConfirmOrderAction;
use Florex\Orders\Actions\ListNewOrdersAction;
use Florex\Orders\Actions\MarkOrderPaidAction;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentMethod;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Exceptions\IllegalStatusTransitionException;
use Florex\Orders\Models\Order;
use Florex\Payments\Actions\RecordTestPaymentAction;
use Florex\Payments\Enums\RefundStatus;
use Florex\Payments\Models\Payment;
use Florex\Payments\Models\Refund;
use Tests\Feature\DomainTestCase;
use Tests\Support\FakeRazorpay;

/**
 * The owner's payment decisions of 14-12-2026, prepaid only since 24-12-2026:
 * - an unpaid online order is awaiting confirmation with payment pending, and
 *   is not an admin's to accept;
 * - a late Razorpay payment is flagged, never auto-confirmed or auto-refunded;
 * - cancelling asks for a refund only when a payment was verified.
 */
class PaymentDecisionsTest extends DomainTestCase
{
    private AdminUser $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = AdminUser::factory()->manager()->create();
        FakeRazorpay::install();
    }

    public function test_an_unpaid_online_order_is_not_a_new_order_and_cannot_be_accepted(): void
    {
        $unpaid = Order::factory()->create();
        $paid = app(MarkOrderPaidAction::class)->handle(Order::factory()->create());

        $queue = app(ListNewOrdersAction::class)->handle()->pluck('id')->all();
        $this->assertSame([$paid->id], $queue);

        $this->expectException(IllegalStatusTransitionException::class);
        app(ConfirmOrderAction::class)->handle($unpaid, $this->admin->id);
    }

    public function test_an_admin_refunds_a_late_payment_and_it_reads_refund_pending(): void
    {
        $order = Order::factory()->create(['status' => OrderStatus::Expired]);
        Payment::factory()->verified()->create(['order_id' => $order->id, 'amount_paise' => 84500]);
        $order = app(MarkOrderPaidAction::class)->handle($order);

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.orders.show', $order->order_number))
            ->assertOk()
            ->assertSee('Late payment - needs review');

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.orders.refund-late-payment', $order->order_number), ['late_reason' => 'Arrived after expiry.'])
            ->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertSame(OrderStatus::Expired, $order->status);
        $this->assertSame(PaymentStatus::RefundPending, $order->payment_status);
        $this->assertSame(RefundStatus::Pending, Refund::query()->sole()->status);
    }

    public function test_cancelling_says_the_refund_is_pending_only_when_there_is_one(): void
    {
        foreach ([true, false] as $paid) {
            $order = Order::factory()->create(['total_paise' => 84500]);
            $number = $order->order_number;

            if ($paid) {
                Payment::factory()->verified()->create(['order_id' => $order->id, 'amount_paise' => 84500]);
                app(MarkOrderPaidAction::class)->handle($order);
            }

            $this->actingAs($this->admin, 'admin')->post(route('admin.orders.cancel', $number), ['reason' => 'Returned'])
                ->assertSessionHas('status', $paid ? "Order {$number} cancelled. The refund is pending." : "Order {$number} cancelled.");
            $this->assertSame($paid ? PaymentStatus::RefundPending : PaymentStatus::Pending, $order->refresh()->payment_status);
        }

        $this->assertSame(84500, Refund::query()->sole()->amount_paise->paise);
    }

    public function test_cancelling_a_test_paid_order_says_it_is_already_refunded(): void
    {
        config(['services.razorpay.bypass' => true]);
        $order = Order::factory()->create();
        app(RecordTestPaymentAction::class)->handle($order);

        $this->actingAs($this->admin, 'admin')->post(route('admin.orders.cancel', $order->order_number), ['reason' => 'Trial order'])
            ->assertSessionHas('status', "Order {$order->order_number} cancelled. The payment is refunded.");
        $this->assertSame(PaymentStatus::Refunded, $order->refresh()->payment_status);
    }

    public function test_cash_collected_on_an_old_cod_order_is_never_refunded_through_razorpay(): void
    {
        $order = Order::factory()->create([
            'payment_method' => PaymentMethod::Cod, 'status' => OrderStatus::Confirmed, 'payment_status' => PaymentStatus::Paid,
        ]);
        Payment::factory()->verified()->create(['order_id' => $order->id, 'method' => Payment::METHOD_CASH, 'razorpay_order_id' => null]);

        app(CancelOrderAction::class)->handle($order, cancelledBy: $this->admin->id, reason: 'Returned', byAdmin: true);

        $this->assertSame(PaymentStatus::RefundPending, $order->refresh()->payment_status);
        $this->assertSame(Payment::METHOD_CASH, Refund::query()->sole()->method);
    }
}
