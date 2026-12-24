<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Payments;

use Florex\Orders\Actions\ExpireUnpaidOrdersAction;
use Florex\Orders\Actions\MarkOrderPaidAction;
use Florex\Payments\Jobs\ProcessWebhookEventJob;
use Florex\Payments\Models\WebhookEvent;
use Illuminate\Support\Facades\Queue;
use RuntimeException;

/**
 * POST /webhooks/razorpay: the authoritative path, for the customer who never
 * came back.
 */
class RazorpayWebhookTest extends PaymentTestCase
{
    public function test_a_captured_payment_confirms_the_order_and_a_replay_changes_nothing(): void
    {
        [$order, $token] = $this->placeOrder();
        $payment = $this->razorpay->pay($this->razorpayOrderId($order));

        $this->flushHeaders();
        $this->webhook('payment.captured', ['payment' => $payment])->assertOk()
            ->assertExactJson(['data' => ['ok' => true]])
            ->assertHeader('X-RateLimit-Limit', 120);
        $this->assertPaidOnce($order);

        Queue::fake();
        $this->webhook('payment.captured', ['payment' => $payment])->assertOk();
        Queue::assertNothingPushed();
        $this->assertNotNull(WebhookEvent::query()->sole()->processed_at);

        $this->verify($token, $payment)->assertOk();
        $this->assertPaidOnce($order);
    }

    public function test_the_work_is_queued_not_done_while_razorpay_waits(): void
    {
        [$order] = $this->placeOrder();
        Queue::fake();

        $this->webhook('payment.captured', ['payment' => $this->razorpay->pay($this->razorpayOrderId($order))])->assertOk();

        Queue::assertPushed(ProcessWebhookEventJob::class, 1);
        $this->assertUnpaid($order);
    }

    public function test_a_wrong_or_unset_secret_is_a_400_and_stores_nothing(): void
    {
        [$order] = $this->placeOrder();
        $payment = $this->razorpay->pay($this->razorpayOrderId($order));

        $this->webhook('payment.captured', ['payment' => $payment], secret: 'wrong')
            ->assertStatus(400)
            ->assertJsonPath('error.code', 'WEBHOOK_SIGNATURE_INVALID');

        // An unset secret must not accept a signature made with an empty one.
        config(['services.razorpay.webhook_secret' => null]);
        $this->webhook('payment.captured', ['payment' => $payment], secret: '')->assertStatus(400);

        $this->assertSame(0, WebhookEvent::query()->count());
        $this->assertUnpaid($order);
    }

    public function test_a_failed_attempt_is_recorded_but_never_undoes_a_paid_order(): void
    {
        [$order] = $this->placeOrder();
        $razorpayOrderId = $this->razorpayOrderId($order);
        $failed = $this->razorpay->pay($razorpayOrderId, ['status' => 'failed']);

        $this->webhook('payment.failed', ['payment' => $failed], 'evt_1')->assertOk();
        $this->assertUnpaid($order);
        $this->assertSame('failed', $order->payment_status->value);

        $this->webhook('payment.captured', ['payment' => $this->razorpay->pay($razorpayOrderId)], 'evt_2')->assertOk();
        $this->assertPaidOnce($order);

        $this->webhook('payment.failed', ['payment' => $failed], 'evt_3')->assertOk();
        $this->assertPaidOnce($order);
        $this->assertSame('captured', $order->payments()->sole()->status->value);
    }

    public function test_a_payment_for_an_expired_order_is_flagged_and_never_confirms_it(): void
    {
        [$order] = $this->placeOrder();
        $razorpayOrderId = $this->razorpayOrderId($order);
        $this->travel(16)->minutes();
        app(ExpireUnpaidOrdersAction::class)->handle();

        $this->webhook('payment.captured', ['payment' => $this->razorpay->pay($razorpayOrderId)])->assertOk();

        $order->refresh();
        $this->assertSame(['expired', 'paid'], [$order->status->value, $order->payment_status->value]);
        $this->assertSame(MarkOrderPaidAction::LATE_PAYMENT_NOTE, $order->statusHistory()->latest('id')->first()->note);
        $this->assertDatabaseCount('refunds', 0);
    }

    public function test_a_payment_of_the_wrong_amount_does_not_pay_the_order(): void
    {
        [$order] = $this->placeOrder();

        $this->webhook('payment.captured', ['payment' => $this->razorpay->pay($this->razorpayOrderId($order), ['amount' => 100])])->assertOk();

        $this->assertUnpaid($order);
    }

    public function test_an_event_that_failed_while_processing_is_processed_when_it_comes_again(): void
    {
        [$order] = $this->placeOrder();
        $payment = $this->razorpay->pay($this->razorpayOrderId($order));

        $this->mock(MarkOrderPaidAction::class)->shouldReceive('handle')->andThrow(new RuntimeException('database gone'));
        $this->webhook('payment.captured', ['payment' => $payment])->assertStatus(500);
        $this->assertNull(WebhookEvent::query()->sole()->processed_at);
        $this->assertUnpaid($order);

        $this->app->forgetInstance(MarkOrderPaidAction::class);
        $this->webhook('payment.captured', ['payment' => $payment])->assertOk();
        $this->assertNotNull(WebhookEvent::query()->sole()->processed_at);
        $this->assertPaidOnce($order);
    }

    public function test_events_about_unknown_things_are_accepted_and_ignored(): void
    {
        $this->webhook('payment.captured', ['payment' => $this->razorpay->pay('order_Unknown')], 'evt_1')->assertOk();
        $this->webhook('refund.processed', ['refund' => ['id' => 'rfnd_X', 'payment_id' => 'pay_X', 'amount' => 1, 'status' => 'processed']], 'evt_2')->assertOk();
        $this->webhook('invoice.paid', [], 'evt_3')->assertOk();

        $this->assertSame(3, WebhookEvent::query()->whereNotNull('processed_at')->count());
    }
}
