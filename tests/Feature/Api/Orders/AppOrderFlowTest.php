<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Orders;

use Florex\Admin\Models\AdminUser;
use Florex\Catalog\Models\ProductVariant;
use Florex\Orders\Actions\AdvanceOrderStatusAction;
use Florex\Orders\Actions\ConfirmOrderAction;
use Florex\Orders\Actions\ExpireUnpaidOrdersAction;
use Florex\Orders\Actions\RejectUnapprovedCodOrdersAction;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Models\Order;
use Illuminate\Support\Carbon;

/**
 * The order journey through the app's API, end to end: cart, quote, placing
 * (online and COD), stock holds, admin approval, fulfilment, cancellation and
 * its request flow, COD cash, and the two time limits.
 */
class AppOrderFlowTest extends OrderTestCase
{
    private AdminUser $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = AdminUser::factory()->manager()->create();
    }

    public function test_a_cod_order_is_held_for_approval_then_confirmed_fulfilled_and_paid_on_collection(): void
    {
        [, $token, $variant] = $this->customerWithCart(79500, 2);
        $variant->forceFill(['stock' => 10])->save();

        $order = $this->placeCod($token, 164000);

        $this->assertSame(OrderStatus::AwaitingConfirmation, $order->status);
        $this->assertSame(PaymentStatus::Pending, $order->payment_status);
        $this->assertStock($variant, stock: 10, reserved: 2);

        app(ConfirmOrderAction::class)->handle($order, $this->admin->id);
        $this->assertStock($variant, stock: 8, reserved: 0);
        $this->assertSame(PaymentStatus::Pending, $order->refresh()->payment_status);

        foreach ([OrderStatus::Processing, OrderStatus::Packed, OrderStatus::Dispatched, OrderStatus::Delivered] as $step) {
            app(AdvanceOrderStatusAction::class)->handle($order->refresh(), $step, $this->admin->id);
        }

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.orders.show', $order->order_number))
            ->assertOk()
            ->assertSee('Cash collected');

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.orders.cash-collected', $order->order_number))
            ->assertSessionHasNoErrors();

        $this->asCustomer($token, 'GET', "orders/{$order->order_number}")
            ->assertOk()
            ->assertJsonPath('data.status', 'delivered')
            ->assertJsonPath('data.payment_status', 'paid')
            ->assertJsonPath('data.payment_method', 'cod');
    }

    public function test_an_online_order_confirms_itself_when_paid_and_expires_when_not(): void
    {
        [, $token, $variant] = $this->customerWithCart(79500);
        $variant->forceFill(['stock' => 5])->save();

        $paid = $this->placedAndPaidOrder($token, 84500);
        $this->assertSame(OrderStatus::Confirmed, $paid->status);
        $this->assertStock($variant, stock: 4, reserved: 0);

        // Placing empties the cart, online or not (FinalizeCheckoutAction), so a
        // second order needs the flowers added again. This one is never paid.
        $this->asCustomer($token, 'POST', 'cart/items', ['variant_id' => $variant->id, 'quantity' => 1])->assertCreated();
        $unpaidNumber = $this->asCustomer($token, 'POST', 'orders', $this->orderPayload(84500))->assertCreated()->json('data.order_number');
        $this->assertStock($variant, stock: 4, reserved: 1);

        Carbon::setTestNow(now()->addMinutes(16));
        app(ExpireUnpaidOrdersAction::class)->handle();
        Carbon::setTestNow();

        $this->assertSame(OrderStatus::Expired, Order::query()->where('order_number', $unpaidNumber)->sole()->status);
        $this->assertStock($variant, stock: 4, reserved: 0);
    }

    public function test_an_unapproved_cod_order_is_rejected_after_thirty_minutes_and_releases_its_stock(): void
    {
        [, $token, $variant] = $this->customerWithCart(79500);
        $variant->forceFill(['stock' => 3])->save();
        $order = $this->placeCod($token, 84500);

        Carbon::setTestNow(now()->addMinutes(31));
        $this->assertSame(1, app(RejectUnapprovedCodOrdersAction::class)->handle());
        Carbon::setTestNow();

        $order->refresh();
        $this->assertSame(OrderStatus::Rejected, $order->status);
        $this->assertSame(PaymentStatus::Pending, $order->payment_status);
        $this->assertStock($variant, stock: 3, reserved: 0);
    }

    public function test_the_last_unit_cannot_be_sold_twice_and_out_of_stock_shows_in_the_app(): void
    {
        [, $first, $variant] = $this->customerWithCart(79500);
        $variant->forceFill(['stock' => 1])->save();
        $this->placeCod($first, 84500);

        [, $second] = $this->customerWithToken();
        $this->asCustomer($second, 'POST', 'cart/items', ['variant_id' => $variant->id, 'quantity' => 1])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'OUT_OF_STOCK');

        $this->getJson($this->url("products/{$variant->product->slug}"))
            ->assertOk()
            ->assertJsonPath('data.product.is_in_stock', false)
            ->assertJsonPath('data.product.variants.0.available_stock', 0);
    }

    public function test_after_processing_starts_cancel_becomes_a_request_an_admin_approves(): void
    {
        [, $token, $variant] = $this->customerWithCart(79500);
        $variant->forceFill(['stock' => 5])->save();
        $order = $this->placeCod($token, 84500);
        app(ConfirmOrderAction::class)->handle($order, $this->admin->id);
        app(AdvanceOrderStatusAction::class)->handle($order->refresh(), OrderStatus::Processing, $this->admin->id);

        $this->asCustomer($token, 'POST', "orders/{$order->order_number}/cancel", ['reason' => 'Wrong date'])
            ->assertOk()
            ->assertJsonPath('data.status', 'processing')
            ->assertJsonPath('data.can_request_cancellation', false);
        $this->assertNotNull($order->refresh()->cancellation_requested_at);

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.orders.show', $order->order_number))
            ->assertOk()
            ->assertSee('Cancellation requested')
            ->assertSee('Wrong date')
            ->assertSee('Cash on delivery');

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.orders.cancel', $order->order_number), ['reason' => 'Cancelled at your request.'])
            ->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertSame(OrderStatus::Cancelled, $order->status);
        $this->assertNull($order->cancellation_requested_at);
        // Already being made up: the flowers are used, stock is not put back.
        $this->assertStock($variant, stock: 4, reserved: 0);
    }

    public function test_free_delivery_minimum_order_and_tax_are_in_the_quote_and_the_order(): void
    {
        $this->setSettings([
            'delivery.free_delivery_threshold_paise' => '150000',
            'orders.minimum_order_paise' => '50000',
        ]);
        [, $token, $variant] = $this->customerWithCart(100000, 2);
        $variant->product->forceFill(['tax_rate_bp' => 500])->save();

        // 2 x 1000 = 2000 subtotal, free delivery, 5% tax = 100.
        $this->asCustomer($token, 'POST', 'orders/quote', $this->quotePayload())
            ->assertOk()
            ->assertJsonPath('data.delivery_charge.paise', 0)
            ->assertJsonPath('data.free_delivery', true)
            ->assertJsonPath('data.tax.paise', 10000)
            ->assertJsonPath('data.total.paise', 210000);

        $order = $this->placeCod($token, 210000);
        $this->assertSame(10000, $order->tax_paise->paise);
        $this->assertSame(500, $order->items()->sole()->tax_rate_bp);

        [, $small] = $this->customerWithCart(30000);
        $this->asCustomer($small, 'POST', 'orders/quote', $this->quotePayload())
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'MINIMUM_ORDER_NOT_MET');
    }

    public function test_an_older_app_that_sends_no_payment_method_or_address_parts_still_orders_online_once_keys_exist(): void
    {
        [, $token] = $this->customerWithCart(79500);

        $this->asCustomer($token, 'POST', 'orders', $this->orderPayload(84500))
            ->assertCreated()
            ->assertJsonPath('data.status', 'awaiting_confirmation')
            ->assertJsonPath('data.payment_status', 'pending')
            ->assertJsonPath('data.payment_method', 'razorpay')
            ->assertJsonPath('data.recipient.full_address', '12 Rose Villa, College Road, Nashik');
    }

    private function placeCod(string $token, int $expectedTotal): Order
    {
        $number = $this->asCustomer($token, 'POST', 'orders', $this->orderPayload($expectedTotal, [
            'payment_method' => 'cod',
            'full_address' => null,
            'house_number' => '12 Rose Villa',
            'street' => 'College Road',
        ]))->assertCreated()->json('data.order_number');

        return Order::query()->where('order_number', $number)->sole();
    }

    private function assertStock(ProductVariant $variant, int $stock, int $reserved): void
    {
        $variant->refresh();

        $this->assertSame([$stock, $reserved], [(int) $variant->stock, (int) $variant->reserved_stock]);
    }
}
