<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Payments;

use Florex\Admin\Models\AdminUser;
use Florex\Orders\Actions\CancelOrderAction;
use Florex\Orders\Actions\ExpireUnpaidOrdersAction;
use Florex\Orders\Actions\MarkOrderPaidAction;
use Florex\Orders\Models\Order;
use Florex\Payments\Actions\HandleWebhookEventAction;
use Florex\Payments\Actions\SendRefundAction;
use Florex\Payments\Exceptions\PaymentGatewayException;
use Florex\Payments\Jobs\SendRefundJob;
use Florex\Payments\Models\Payment;
use Florex\Payments\Models\Refund;
use Florex\Payments\Models\WebhookEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use RuntimeException;

/**
 * Money going back, and money that arrived without FLOREX hearing of it.
 */
class RefundAndReconcileTest extends PaymentTestCase
{
    public function test_a_cancelled_order_is_refunded_when_razorpay_says_so_and_not_before(): void
    {
        $order = $this->paidOrder();
        app(CancelOrderAction::class)->handle($order, reason: 'Changed my mind');

        $refund = Refund::query()->sole();
        $this->assertSame(['refund_pending', 'pending'], [$order->refresh()->payment_status->value, $refund->status->value]);
        $sent = end($this->razorpay->requests);
        $this->assertSame(self::TOTAL, $sent->data()['amount']);
        $this->assertSame(["refund-{$refund->id}-{$refund->payment->razorpay_payment_id}"], $sent->header('X-Refund-Idempotency'));

        // Running the job again must not refund twice.
        $calls = count($this->razorpay->requests);
        SendRefundJob::dispatchSync($refund->id);
        $this->assertCount($calls, $this->razorpay->requests);

        $event = ['id' => $refund->razorpay_refund_id, 'payment_id' => $refund->payment->razorpay_payment_id, 'amount' => self::TOTAL, 'status' => 'processed'];
        $this->webhook('refund.processed', ['refund' => $event], 'evt_r1')->assertOk();
        $this->webhook('refund.failed', ['refund' => ['status' => 'failed'] + $event], 'evt_r2')->assertOk();

        $this->assertSame(['cancelled', 'refunded'], [$order->refresh()->status->value, $order->payment_status->value]);
        $this->assertSame('processed', $refund->refresh()->status->value);
        $this->assertNotNull($refund->processed_at);
        $this->assertSame('refunded', $refund->payment->refresh()->status->value);
        $this->assertSame(1, $order->statusHistory()->where('note', 'Refund completed.')->count());
    }

    public function test_a_refund_webhook_that_overtakes_our_own_call_is_matched_by_its_payment(): void
    {
        $order = $this->paidOrder();
        Queue::fake();
        app(CancelOrderAction::class)->handle($order);
        $refund = Refund::query()->sole();

        $this->app->make(HandleWebhookEventAction::class)->handle(
            WebhookEvent::query()->create(['event_id' => 'evt_x', 'event_type' => 'refund.processed', 'payload' => [
                'payload' => ['refund' => ['entity' => ['id' => 'rfnd_Early', 'payment_id' => $refund->payment->razorpay_payment_id, 'amount' => self::TOTAL, 'status' => 'processed']]],
            ]])->id,
        );

        $this->assertSame(['rfnd_Early', 'processed'], [$refund->refresh()->razorpay_refund_id, $refund->status->value]);
        $this->assertSame('refunded', $order->refresh()->payment_status->value);
    }

    public function test_a_failed_refund_stays_visible_as_not_returned(): void
    {
        $this->razorpay->refundStatus = 'failed';
        $order = $this->paidOrder();
        app(CancelOrderAction::class)->handle($order);

        $this->assertSame('failed', Refund::query()->sole()->status->value);
        $this->assertSame('refund_pending', $order->refresh()->payment_status->value);
    }

    public function test_a_refund_razorpay_could_not_take_stays_pending_for_the_next_try(): void
    {
        $order = $this->paidOrder();
        Queue::fake();
        app(CancelOrderAction::class)->handle($order);
        $refund = Refund::query()->sole();
        $this->razorpay->isDown = true;

        try {
            app(SendRefundAction::class)->handle($refund->id);
            $this->fail('The job has to fail, or the queue would not try again.');
        } catch (PaymentGatewayException) {
            $this->assertSame('pending', $refund->refresh()->status->value);
        }

        $this->razorpay->isDown = false;
        app(SendRefundAction::class)->handle($refund->id);
        $this->assertNotNull($refund->refresh()->razorpay_refund_id);
    }

    public function test_a_cancellation_that_rolls_back_refunds_nobody(): void
    {
        $order = $this->paidOrder();
        $calls = count($this->razorpay->requests);

        try {
            DB::transaction(function () use ($order): void {
                app(CancelOrderAction::class)->handle($order);
                throw new RuntimeException('rolled back');
            });
        } catch (RuntimeException) {
        }

        $this->assertCount($calls, $this->razorpay->requests);
        $this->assertSame(0, Refund::query()->count());
    }

    public function test_cash_from_an_old_cod_order_is_never_sent_to_razorpay(): void
    {
        $order = Order::factory()->confirmed()->create(['payment_method' => 'cod']);
        Payment::factory()->verified()->create(['order_id' => $order->id, 'method' => Payment::METHOD_CASH, 'razorpay_order_id' => null]);

        app(CancelOrderAction::class)->handle($order, byAdmin: true);
        SendRefundJob::dispatchSync(Refund::query()->sole()->id);

        $this->assertSame([], $this->razorpay->requests);
        $this->assertSame('pending', Refund::query()->sole()->status->value);
    }

    public function test_an_order_paid_unnoticed_is_confirmed_instead_of_expired(): void
    {
        [$order] = $this->placeOrder();
        $this->razorpay->pay($this->razorpayOrderId($order));
        $this->travel(16)->minutes();

        $this->assertSame(0, app(ExpireUnpaidOrdersAction::class)->handle());

        $this->assertPaidOnce($order);
    }

    public function test_an_unpaid_order_still_expires_while_razorpay_is_down(): void
    {
        [$order] = $this->placeOrder();
        $this->razorpay->isDown = true;
        $this->travel(16)->minutes();

        $this->assertSame(1, app(ExpireUnpaidOrdersAction::class)->handle());
        $this->assertSame('expired', $order->refresh()->status->value);
    }

    public function test_the_sweep_settles_stuck_payments_and_leaves_fresh_ones_alone(): void
    {
        [$order] = $this->placeOrder();
        $this->razorpay->pay($this->razorpayOrderId($order), ['status' => 'failed']);
        $this->razorpay->pay($this->razorpayOrderId($order));

        $this->artisan('florex:payments:reconcile')->expectsOutput('Nothing to settle.')->assertSuccessful();
        $this->travel(5)->minutes();
        $this->artisan('florex:payments:reconcile')->expectsOutput('Settled 1 payment(s).')->assertSuccessful();
        $this->artisan('florex:payments:reconcile')->expectsOutput('Nothing to settle.')->assertSuccessful();

        $this->assertPaidOnce($order);
    }

    public function test_the_hourly_sweep_also_finds_late_payments_on_ended_orders(): void
    {
        [$expired] = $this->placeOrder();
        [$cancelled] = $this->placeOrder();
        app(CancelOrderAction::class)->handle($cancelled, AdminUser::factory()->manager()->create()->id, byAdmin: true);
        $this->travel(16)->minutes();
        app(ExpireUnpaidOrdersAction::class)->handle();
        $this->razorpay->pay($this->razorpayOrderId($expired));
        $this->razorpay->pay($this->razorpayOrderId($cancelled));

        $this->artisan('florex:payments:reconcile')->expectsOutput('Nothing to settle.');
        $this->artisan('florex:payments:reconcile', ['--all' => true])->expectsOutput('Settled 2 payment(s).');

        $this->assertSame(['expired', 'paid'], [$expired->refresh()->status->value, $expired->payment_status->value]);
        $this->assertSame(['cancelled', 'paid'], [$cancelled->refresh()->status->value, $cancelled->payment_status->value]);
        $this->assertSame(MarkOrderPaidAction::CANCELLED_PAYMENT_NOTE, $cancelled->statusHistory()->latest('id')->first()->note);
    }

    private function paidOrder(): Order
    {
        [$order] = $this->placeOrder();
        $this->webhook('payment.captured', ['payment' => $this->razorpay->pay($this->razorpayOrderId($order))], 'evt_paid')->assertOk();

        return $order->refresh();
    }
}
