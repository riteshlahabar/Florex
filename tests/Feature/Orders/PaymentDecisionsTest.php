<?php

declare(strict_types=1);

namespace Tests\Feature\Orders;

use App\Support\Admin\TableQuery;
use Florex\Admin\Models\AdminUser;
use Florex\Orders\Actions\CancelOrderAction;
use Florex\Orders\Actions\ConfirmOrderAction;
use Florex\Orders\Actions\MarkOrderPaidAction;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentMethod;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Exceptions\IllegalStatusTransitionException;
use Florex\Orders\Models\Order;
use Florex\Orders\Repositories\Admin\ConfirmationQueueRepository;
use Florex\Payments\Enums\RefundStatus;
use Florex\Payments\Models\Payment;
use Florex\Payments\Models\Refund;
use Tests\Feature\DomainTestCase;

/**
 * The owner's payment decisions of 14-12-2026:
 * - an unpaid online order is awaiting confirmation with payment pending, and
 *   is not an admin's to accept;
 * - a late Razorpay payment is flagged, never auto-confirmed or auto-refunded;
 * - collected COD cash is refunded by hand and recorded by an admin.
 */
class PaymentDecisionsTest extends DomainTestCase
{
    private AdminUser $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = AdminUser::factory()->manager()->create();
    }

    public function test_an_unpaid_online_order_is_not_in_the_queue_and_cannot_be_accepted(): void
    {
        $unpaid = Order::factory()->create();
        $cod = Order::factory()->create(['payment_method' => PaymentMethod::Cod]);

        $queue = app(ConfirmationQueueRepository::class)->paginateForTable(new TableQuery)->pluck('id')->all();
        $this->assertSame([$cod->id], $queue);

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

    public function test_collected_cod_cash_is_refunded_by_hand_and_recorded(): void
    {
        $order = $this->deliveredCodOrder();

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.orders.cash-collected', $order->order_number))
            ->assertSessionHasNoErrors();
        $this->assertSame(Payment::METHOD_CASH, Payment::query()->sole()->method);

        // Cash collected, then the order is cancelled (e.g. returned before processing).
        $order->forceFill(['status' => OrderStatus::Confirmed])->save();
        app(CancelOrderAction::class)->handle($order->refresh(), cancelledBy: $this->admin->id, reason: 'Returned', byAdmin: true);

        $order->refresh();
        $this->assertSame(PaymentStatus::RefundPending, $order->payment_status);
        $this->assertSame('cash', Refund::query()->sole()->method);

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.orders.cash-refund', $order->order_number), [
                'refund_amount' => '845', 'refunded_on' => now('Asia/Kolkata')->format('Y-m-d'), 'refund_note' => 'Handed over',
            ])
            ->assertSessionHasNoErrors();

        $refund = Refund::query()->sole();
        $this->assertSame(PaymentStatus::Refunded, $order->refresh()->payment_status);
        $this->assertSame(RefundStatus::Processed, $refund->status);
        $this->assertSame(84500, $refund->amount_paise->paise);
        $this->assertSame($this->admin->id, (int) $refund->processed_by);
        $this->assertNotNull($refund->processed_at);
    }

    public function test_part_of_the_cash_returned_reads_partially_refunded(): void
    {
        $order = $this->deliveredCodOrder();
        $this->actingAs($this->admin, 'admin')->post(route('admin.orders.cash-collected', $order->order_number));
        $order->forceFill(['status' => OrderStatus::Confirmed])->save();
        app(CancelOrderAction::class)->handle($order->refresh(), cancelledBy: $this->admin->id, reason: 'Returned', byAdmin: true);

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.orders.cash-refund', $order->order_number), [
                'refund_amount' => '500', 'refunded_on' => now('Asia/Kolkata')->format('Y-m-d'),
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(PaymentStatus::PartiallyRefunded, $order->refresh()->payment_status);
    }

    public function test_cod_cash_never_collected_creates_no_refund(): void
    {
        $order = Order::factory()->create(['payment_method' => PaymentMethod::Cod, 'status' => OrderStatus::Confirmed]);

        app(CancelOrderAction::class)->handle($order, cancelledBy: $this->admin->id, reason: 'Changed mind', byAdmin: true);

        $this->assertSame(PaymentStatus::Pending, $order->refresh()->payment_status);
        $this->assertSame(0, Refund::query()->count());

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.orders.cash-refund', $order->order_number), [
                'refund_amount' => '845', 'refunded_on' => now('Asia/Kolkata')->format('Y-m-d'),
            ])
            ->assertSessionHasErrors('refund_amount');
    }

    public function test_cancelling_says_the_refund_is_pending_only_when_there_is_one(): void
    {
        foreach ([true, false] as $collected) {
            $order = $this->deliveredCodOrder();
            $number = $order->order_number;

            if ($collected) {
                $this->actingAs($this->admin, 'admin')->post(route('admin.orders.cash-collected', $number));
            }

            $order->refresh()->forceFill(['status' => OrderStatus::Confirmed])->save();
            $this->actingAs($this->admin, 'admin')->post(route('admin.orders.cancel', $number), ['reason' => 'Returned'])
                ->assertSessionHas('status', $collected ? "Order {$number} cancelled. The refund is pending." : "Order {$number} cancelled.");
        }

        $number = Order::query()->where('payment_status', PaymentStatus::RefundPending)->sole()->order_number;
        $this->post(route('admin.orders.cash-refund', $number), ['refund_amount' => '19.95', 'refunded_on' => now('Asia/Kolkata')->format('Y-m-d')])
            ->assertSessionHasNoErrors();
        $this->assertSame(1995, Refund::query()->sole()->amount_paise->paise);
    }

    private function deliveredCodOrder(): Order
    {
        return Order::factory()->create([
            'payment_method' => PaymentMethod::Cod,
            'status' => OrderStatus::Delivered,
            'total_paise' => 84500,
        ]);
    }
}
