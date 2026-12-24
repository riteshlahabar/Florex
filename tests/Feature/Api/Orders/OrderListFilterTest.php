<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Orders;

use Florex\Customers\Models\User;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentMethod;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Models\Order;
use Illuminate\Support\Facades\DB;

/**
 * GET /orders?status=active|past&q=... - the app's "My order" and order
 * history tabs. Every filter narrows the caller's own orders and nothing else.
 */
class OrderListFilterTest extends OrderTestCase
{
    public function test_active_returns_only_orders_still_on_their_way(): void
    {
        [$user, $token] = $this->customerWithToken();
        $this->orderFor($user, OrderStatus::Confirmed, 'FX20001');
        $this->orderFor($user, OrderStatus::Dispatched, 'FX20002');
        $this->orderFor($user, OrderStatus::Delivered, 'FX20003');
        $this->orderFor($user, OrderStatus::Cancelled, 'FX20004');

        $numbers = $this->asCustomer($token, 'GET', 'orders?status=active')
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.is_active', true)
            ->json('data.*.order_number');

        $this->assertEqualsCanonicalizing(['FX20001', 'FX20002'], $numbers);
    }

    public function test_past_returns_the_finished_orders(): void
    {
        [$user, $token] = $this->customerWithToken();
        $this->orderFor($user, OrderStatus::AwaitingConfirmation, 'FX20011');
        $this->orderFor($user, OrderStatus::Delivered, 'FX20012');
        $this->orderFor($user, OrderStatus::Rejected, 'FX20013');
        $this->orderFor($user, OrderStatus::Expired, 'FX20014');

        $numbers = $this->asCustomer($token, 'GET', 'orders?status=past')
            ->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('data.0.is_active', false)
            ->json('data.*.order_number');

        $this->assertEqualsCanonicalizing(['FX20012', 'FX20013', 'FX20014'], $numbers);
    }

    public function test_without_a_status_every_order_is_listed(): void
    {
        [$user, $token] = $this->customerWithToken();
        $this->orderFor($user, OrderStatus::Confirmed, 'FX20021');
        $this->orderFor($user, OrderStatus::Delivered, 'FX20022');

        $this->asCustomer($token, 'GET', 'orders')->assertOk()->assertJsonPath('meta.total', 2);
    }

    public function test_search_matches_part_of_the_order_number(): void
    {
        [$user, $token] = $this->customerWithToken();
        $this->orderFor($user, OrderStatus::Confirmed, 'FX10015');
        $this->orderFor($user, OrderStatus::Confirmed, 'FX10150');
        $this->orderFor($user, OrderStatus::Confirmed, 'FX20999');

        $this->asCustomer($token, 'GET', 'orders?q=FX10015')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.order_number', 'FX10015');

        $this->asCustomer($token, 'GET', 'orders?q=015')->assertOk()->assertJsonPath('meta.total', 2);

        // LIKE wildcards in the term are matched literally.
        $this->asCustomer($token, 'GET', 'orders?q=%25')->assertOk()->assertJsonPath('meta.total', 0);
    }

    public function test_search_combines_with_status(): void
    {
        [$user, $token] = $this->customerWithToken();
        $this->orderFor($user, OrderStatus::Packed, 'FX30001');
        $this->orderFor($user, OrderStatus::Delivered, 'FX30002');
        $this->orderFor($user, OrderStatus::Packed, 'FX40001');

        $this->asCustomer($token, 'GET', 'orders?status=active&q=FX300')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.order_number', 'FX30001');

        $this->asCustomer($token, 'GET', 'orders?status=past&q=FX300')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.order_number', 'FX30002');
    }

    public function test_an_unknown_status_is_a_field_error(): void
    {
        [, $token] = $this->customerWithToken();

        $this->asCustomer($token, 'GET', 'orders?status=shipped')
            ->assertStatus(422)
            ->assertJsonPath('error.errors.status.0', 'Status must be active or past.');
    }

    public function test_another_customers_orders_never_appear(): void
    {
        [$user, $token] = $this->customerWithToken();
        [$other] = $this->customerWithToken();
        $this->orderFor($user, OrderStatus::Confirmed, 'FX50001');
        $this->orderFor($other, OrderStatus::Confirmed, 'FX50002');
        $this->orderFor($other, OrderStatus::Delivered, 'FX50003');

        foreach (['orders', 'orders?status=active', 'orders?status=past', 'orders?q=FX5000'] as $path) {
            $numbers = $this->asCustomer($token, 'GET', $path)->assertOk()->json('data.*.order_number');
            $this->assertNotContains('FX50002', $numbers, $path);
            $this->assertNotContains('FX50003', $numbers, $path);
        }
    }

    public function test_each_order_carries_what_the_current_order_card_needs(): void
    {
        [$user, $token] = $this->customerWithToken();
        $order = $this->orderFor($user, OrderStatus::Confirmed, 'FX60001');

        $this->asCustomer($token, 'GET', 'orders?status=active')
            ->assertOk()
            ->assertJsonPath('data.0.items.0.product_name', 'Red Roses')
            ->assertJsonPath('data.0.items.0.variant_name', '12 stems')
            ->assertJsonPath('data.0.items.0.quantity', 2)
            ->assertJsonPath('data.0.total.paise', 84500)
            ->assertJsonPath('data.0.delivery_slot_label', $this->slot->label)
            ->assertJsonPath('data.0.payment_method_label', $order->payment_method->label())
            ->assertJsonPath('data.0.timeline.0.status', 'awaiting_confirmation')
            ->assertJsonPath('data.0.timeline.1.status', 'confirmed')
            ->assertJsonPath('data.0.latest_update.status', 'confirmed')
            ->assertJsonStructure(['data' => [[
                'delivery_date', 'delivery_date_iso', 'payment_status_label',
                'latest_update' => ['status', 'status_label', 'note', 'at', 'at_iso'],
            ]]]);
    }

    public function test_the_query_count_does_not_grow_with_the_number_of_orders(): void
    {
        [$user, $token] = $this->customerWithToken();
        $this->orderFor($user, OrderStatus::Confirmed, 'FX70001');
        // Warm-up: the token's last-used stamp and the settings cache are one-offs.
        $this->asCustomer($token, 'GET', 'orders?status=active')->assertOk();
        $fewQueries = $this->countQueries(fn () => $this->asCustomer($token, 'GET', 'orders?status=active')->assertOk());

        foreach (range(2, 6) as $n) {
            $this->orderFor($user, OrderStatus::Processing, 'FX7000'.$n);
        }
        $manyQueries = $this->countQueries(fn () => $this->asCustomer($token, 'GET', 'orders?status=active')
            ->assertOk()
            ->assertJsonPath('meta.total', 6));

        $this->assertSame($fewQueries, $manyQueries);
    }

    private function orderFor(User $user, OrderStatus $status, string $number): Order
    {
        $order = Order::factory()->create([
            'user_id' => $user->id,
            'order_number' => $number,
            'status' => $status,
            'payment_status' => PaymentStatus::Paid,
            'payment_method' => PaymentMethod::Razorpay,
            'delivery_slot_id' => $this->slot->id,
        ]);

        $variant = $this->variant(39750);
        $order->items()->create([
            'product_variant_id' => $variant->id,
            'product_name' => 'Red Roses',
            'variant_name' => '12 stems',
            'sku' => 'FLO-ROSE-'.substr($number, -3),
            'quantity' => 2,
            'unit_price_paise' => 39750,
            'line_total_paise' => 79500,
            'tax_rate_bp' => 0,
            'tax_paise' => 0,
        ]);

        $order->statusHistory()->create(['from_status' => null, 'to_status' => 'awaiting_confirmation']);
        if ($status !== OrderStatus::AwaitingConfirmation) {
            $order->statusHistory()->create(['from_status' => 'awaiting_confirmation', 'to_status' => $status->value]);
        }

        return $order;
    }

    private function countQueries(callable $request): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $request();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }
}
