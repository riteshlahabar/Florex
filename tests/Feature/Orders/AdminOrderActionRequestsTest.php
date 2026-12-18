<?php

declare(strict_types=1);

namespace Tests\Feature\Orders;

use Florex\Admin\Models\AdminUser;
use Florex\Orders\Actions\CancelOrderAction;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentMethod;
use Florex\Orders\Models\Order;
use Florex\Payments\Models\Refund;
use Tests\Feature\DomainTestCase;

/**
 * The admin order buttons validate through Form Requests: each field fails
 * with its own message, and the cash refund's rupees and date are read by the
 * request, not the controller.
 */
class AdminOrderActionRequestsTest extends DomainTestCase
{
    private AdminUser $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = AdminUser::factory()->manager()->create();
    }

    public function test_cancelling_needs_a_reason(): void
    {
        $order = $this->codOrder(OrderStatus::Confirmed);

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.orders.cancel', $order->order_number), ['reason' => ''])
            ->assertSessionHasErrors(['reason' => 'Give the customer a reason for the cancellation.']);

        $this->assertSame(OrderStatus::Confirmed, $order->refresh()->status);
    }

    public function test_declining_a_cancellation_needs_a_reason(): void
    {
        $order = $this->codOrder(OrderStatus::Processing);

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.orders.decline-cancellation', $order->order_number), [])
            ->assertSessionHasErrors(['decline_reason' => 'Tell the customer why the order goes ahead.']);
    }

    public function test_refunding_a_late_payment_needs_a_reason(): void
    {
        $order = $this->codOrder(OrderStatus::Expired);

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.orders.refund-late-payment', $order->order_number), ['late_reason' => ''])
            ->assertSessionHasErrors(['late_reason' => 'Give a reason for the refund.']);
    }

    public function test_a_cash_refund_names_each_bad_field(): void
    {
        $order = $this->codOrder(OrderStatus::Delivered);

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.orders.cash-refund', $order->order_number), [])
            ->assertSessionHasErrors([
                'refund_amount' => 'Enter the amount handed back, in rupees.',
                'refunded_on' => 'Enter the date the cash was returned.',
            ]);

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.orders.cash-refund', $order->order_number), [
                'refund_amount' => '845.505',
                'refunded_on' => now('Asia/Kolkata')->addDays(2)->format('Y-m-d'),
            ])
            ->assertSessionHasErrors([
                'refund_amount' => 'Enter rupees, e.g. 845 or 845.50.',
                'refunded_on' => 'The refund date cannot be in the future.',
            ]);
    }

    public function test_a_cash_refund_reads_rupees_as_paise_and_the_date_as_an_ist_day(): void
    {
        $order = $this->codOrder(OrderStatus::Delivered);
        $this->actingAs($this->admin, 'admin')->post(route('admin.orders.cash-collected', $order->order_number));
        $order->refresh()->forceFill(['status' => OrderStatus::Confirmed])->save();
        app(CancelOrderAction::class)->handle($order->refresh(), cancelledBy: $this->admin->id, reason: 'Returned', byAdmin: true);

        $day = now('Asia/Kolkata')->subDay()->format('Y-m-d');

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.orders.cash-refund', $order->order_number), [
                'refund_amount' => '120.50', 'refunded_on' => $day, 'refund_note' => 'Counter',
            ])
            ->assertSessionHasNoErrors();

        $refund = Refund::query()->sole();
        $this->assertSame(12050, $refund->amount_paise->paise);
        $this->assertSame($day.' 00:00', $refund->processed_at->format('Y-m-d H:i'));
        $this->assertStringEndsWith('| Counter', (string) $refund->reason);
    }

    private function codOrder(OrderStatus $status): Order
    {
        return Order::factory()->create([
            'payment_method' => PaymentMethod::Cod,
            'status' => $status,
            'total_paise' => 84500,
        ]);
    }
}
