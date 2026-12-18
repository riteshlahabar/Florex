<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Orders;

use Florex\Orders\Enums\OrderStatus;

/**
 * Reading, tracking and cancelling an order.
 *
 * Order numbers are sequential (FX10248), so the lookup must be caller-scoped
 * and answer 404 rather than 403 - a 403 would confirm which numbers exist and
 * let someone walk the sequence to count FLOREX's orders.
 */
class OrderAccessTest extends OrderTestCase
{
    public function test_a_customer_sees_only_their_own_orders(): void
    {
        [, $mine] = $this->customerWithCart(79500);
        $this->asCustomer($mine, 'POST', 'orders', $this->orderPayload(84500))->assertCreated();

        [, $theirs] = $this->customerWithCart(50000);
        $this->asCustomer($theirs, 'POST', 'orders', $this->orderPayload(55000))->assertCreated();

        $this->asCustomer($mine, 'GET', 'orders')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.total.paise', 84500)
            ->assertJsonStructure(['data' => [['order_number', 'status', 'status_label', 'delivery_date']]]);
    }

    public function test_the_status_label_is_the_admin_editable_wording(): void
    {
        [, $token] = $this->customerWithCart(79500);
        $this->asCustomer($token, 'POST', 'orders', $this->orderPayload(84500))->assertCreated();

        $this->setSettings(['orders.status_label.pending_payment' => 'Waiting for your payment']);

        $this->asCustomer($token, 'GET', 'orders')
            ->assertOk()
            // The machine value never changes; the wording is a database row.
            ->assertJsonPath('data.0.status', OrderStatus::AwaitingConfirmation->value)
            ->assertJsonPath('data.0.status_label', 'Waiting for your payment');
    }

    public function test_another_customers_order_is_a_404_on_read_track_and_cancel(): void
    {
        [, $ownerToken] = $this->customerWithCart(79500);
        $number = (string) $this->asCustomer($ownerToken, 'POST', 'orders', $this->orderPayload(84500))
            ->assertCreated()
            ->json('data.order_number');

        [, $attackerToken] = $this->customerWithToken();

        // 404 on every verb - never 403, which would confirm it exists.
        $this->asCustomer($attackerToken, 'GET', "orders/{$number}")
            ->assertStatus(404)
            ->assertJsonPath('error.code', 'NOT_FOUND');

        $this->asCustomer($attackerToken, 'GET', "orders/{$number}/tracking")
            ->assertStatus(404)
            ->assertJsonPath('error.code', 'NOT_FOUND');

        $this->asCustomer($attackerToken, 'POST', "orders/{$number}/cancel")
            ->assertStatus(404)
            ->assertJsonPath('error.code', 'NOT_FOUND');

        // Untouched.
        $this->assertDatabaseHas('orders', [
            'order_number' => $number,
            'status' => OrderStatus::AwaitingConfirmation->value,
        ]);
    }

    public function test_tracking_returns_the_transitions_that_actually_happened(): void
    {
        [, $token] = $this->customerWithCart(79500);
        $order = $this->placedAndPaidOrder($token, 84500);

        $this->asCustomer($token, 'GET', "orders/{$order->order_number}/tracking")
            ->assertOk()
            ->assertJsonPath('data.order.order_number', $order->order_number)
            // Written once per transition: created, then confirmed by the
            // verified payment. Payment is not an order status.
            ->assertJsonPath('data.timeline.0.status', OrderStatus::AwaitingConfirmation->value)
            ->assertJsonPath('data.timeline.1.status', OrderStatus::Confirmed->value)
            ->assertJsonCount(2, 'data.timeline')
            ->assertJsonStructure(['data' => ['timeline' => [['status', 'status_label', 'note', 'at', 'at_iso']]]]);
    }

    public function test_a_verified_online_payment_confirms_the_order(): void
    {
        [, $token] = $this->customerWithCart(79500);
        $order = $this->placedAndPaidOrder($token, 84500);

        $this->asCustomer($token, 'GET', "orders/{$order->order_number}")
            ->assertOk()
            ->assertJsonPath('data.status', OrderStatus::Confirmed->value)
            ->assertJsonPath('data.is_awaiting_confirmation', false)
            ->assertJsonPath('data.payment_status', 'paid')
            ->assertJsonPath('data.is_cancellable', true)
            ->assertJsonPath('data.cancellation_closed_reason', null);
    }

    public function test_a_customer_can_cancel_a_paid_order_before_processing(): void
    {
        [, $token] = $this->customerWithCart(79500);
        $order = $this->placedAndPaidOrder($token, 84500);

        $this->asCustomer($token, 'POST', "orders/{$order->order_number}/cancel", [
            'reason' => 'Changed my mind about the date.',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', OrderStatus::Cancelled->value)
            ->assertJsonPath('data.is_cancellable', false);

        $this->assertDatabaseHas('orders', [
            'order_number' => $order->order_number,
            'status' => OrderStatus::Cancelled->value,
        ]);
    }

    public function test_an_unpaid_order_cannot_be_cancelled_through_this_endpoint(): void
    {
        [, $token] = $this->customerWithCart(79500);
        $number = (string) $this->asCustomer($token, 'POST', 'orders', $this->orderPayload(84500))
            ->assertCreated()
            ->json('data.order_number');

        // An unpaid online order is not the customer's to cancel - there is
        // nothing to refund and the payment attempt may still land; it expires.
        $this->asCustomer($token, 'POST', "orders/{$number}/cancel")
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'ORDER_NOT_CANCELLABLE');

        // The flag must agree with the refusal, or the app offers a button
        // the server then turns down.
        $this->asCustomer($token, 'GET', "orders/{$number}")
            ->assertOk()
            ->assertJsonPath('data.is_awaiting_payment', true)
            ->assertJsonPath('data.is_cancellable', false);
    }

    public function test_an_order_past_the_cutoff_is_not_flagged_cancellable(): void
    {
        [, $token] = $this->customerWithCart(79500);
        $order = $this->placedAndPaidOrder($token, 84500);

        $this->setSettings(['orders.cancellation_cutoff_hours' => '100000']);

        $this->asCustomer($token, 'GET', "orders/{$order->order_number}")
            ->assertOk()
            ->assertJsonPath('data.is_cancellable', false)
            ->assertJsonPath('data.cancellation_closed_reason', 'Orders can only be cancelled up to 100000 hours before the delivery date.');
    }

    public function test_a_client_cannot_claim_to_be_an_admin_to_dodge_the_cutoff(): void
    {
        [, $token] = $this->customerWithCart(79500);
        $order = $this->placedAndPaidOrder($token, 84500);

        // Widen the cutoff so far that this order is now past it. A customer
        // may no longer cancel; an admin still could.
        $this->setSettings(['orders.cancellation_cutoff_hours' => '100000']);

        // `by_admin` is what skips the cutoff inside the Action, so it must not
        // be accepted from the request - the controller always passes false.
        $this->asCustomer($token, 'POST', "orders/{$order->order_number}/cancel", [
            'by_admin' => true,
            'reason' => 'Let me through.',
        ])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'ORDER_NOT_CANCELLABLE');

        $this->assertDatabaseHas('orders', [
            'order_number' => $order->order_number,
            'status' => OrderStatus::Confirmed->value,
        ]);
    }

    public function test_the_same_order_is_cancellable_before_the_cutoff(): void
    {
        // The counterpart to the test above: proves the refusal there is the
        // cutoff doing its job, not cancellation being broken outright.
        [, $token] = $this->customerWithCart(79500);
        $order = $this->placedAndPaidOrder($token, 84500);

        $this->asCustomer($token, 'POST', "orders/{$order->order_number}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', OrderStatus::Cancelled->value);
    }

    public function test_the_order_endpoints_require_authentication(): void
    {
        $this->getJson($this->url('orders'))
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');

        $this->postJson($this->url('orders/quote'), $this->quotePayload())->assertStatus(401);
        $this->getJson($this->url('orders/FX10001'))->assertStatus(401);
        $this->postJson($this->url('orders/FX10001/cancel'))->assertStatus(401);
    }
}
