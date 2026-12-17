<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Admin\Models\AdminUser;
use Florex\Cart\Models\Cart;
use Florex\Customers\Models\Address;
use Florex\Customers\Models\User;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentMethod;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Models\Order;
use Illuminate\Support\Facades\DB;

/**
 * The website's order journey: checkout page -> Place order (COD) -> order
 * page -> admin approval in the confirmation queue -> customer cancels.
 * Refusals (stock, minimum order, online payment not configured) come back to
 * checkout with their message.
 */
class WebOrderFlowTest extends CheckoutTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (DB::table('order_number_sequence')->count() === 0) {
            DB::table('order_number_sequence')->insert(['next_value' => 10001]);
        }
    }

    public function test_a_customer_places_a_cod_order_from_the_website_and_an_admin_approves_it(): void
    {
        [$customer, $cart, $address] = $this->readyToOrder();

        $this->get(route('checkout'))->assertOk()->assertSee('PLACE ORDER');

        $response = $this->post(route('checkout.store'), $this->payload($address, 84500));

        $order = Order::query()->sole();
        $response->assertRedirect(route('order.success', $order->order_number));
        $this->assertSame(OrderStatus::AwaitingConfirmation, $order->status);
        $this->assertSame(PaymentMethod::Cod, $order->payment_method);
        $this->assertSame(PaymentStatus::Pending, $order->payment_status);
        $this->assertSame('Nashik', $order->city);
        // The order took the cart's line; the cart is emptied.
        $this->assertSame(0, $cart->items()->count());
        $this->assertSame(1, $order->items()->count());

        $this->get(route('account.orders.show', $order->order_number))->assertOk()->assertSee($order->order_number);

        $admin = AdminUser::factory()->manager()->create();
        $this->actingAs($admin, 'admin')
            ->post(route('admin.orders.confirm', $order->id))
            ->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Confirmed, $order->refresh()->status);

        $this->actingAs($customer)
            ->post(route('account.orders.cancel', $order->order_number))
            ->assertRedirect(route('account.orders.show', $order->order_number));
        $this->assertSame(OrderStatus::Cancelled, $order->refresh()->status);
        // COD, never paid: nothing to refund.
        $this->assertSame(PaymentStatus::Pending, $order->payment_status);
    }

    public function test_online_payment_is_refused_until_razorpay_is_configured(): void
    {
        config(['services.razorpay.key_id' => null, 'services.razorpay.key_secret' => null]);
        [, , $address] = $this->readyToOrder();

        $this->from(route('checkout'))
            ->post(route('checkout.store'), [...$this->payload($address, 84500), 'payment_method' => 'razorpay'])
            ->assertRedirect(route('checkout'))
            ->assertSessionHasErrors('payment_method');

        $this->assertSame(0, Order::query()->count());
    }

    public function test_an_out_of_stock_cart_is_refused_with_the_reason(): void
    {
        [, $cart, $address] = $this->readyToOrder();
        $cart->items()->sole()->variant->forceFill(['stock' => 0])->save();

        $this->from(route('checkout'))
            ->post(route('checkout.store'), $this->payload($address, 84500))
            ->assertRedirect(route('checkout'))
            ->assertSessionHasErrors(['checkout' => 'Crimson Roses - '.$cart->items()->sole()->variant->name.' is out of stock.']);

        $this->assertSame(0, Order::query()->count());
    }

    public function test_someone_elses_address_cannot_be_used(): void
    {
        $this->readyToOrder();
        $stranger = Address::query()->create($this->rawAddress(User::factory()->create()->id));

        $this->post(route('checkout.store'), $this->payload($stranger, 84500))
            ->assertSessionHasErrors('address_id');

        $this->assertSame(0, Order::query()->count());
    }

    /**
     * @return array{0: User, 1: Cart, 2: Address}
     */
    private function readyToOrder(): array
    {
        $customer = $this->signIn();
        $cart = $this->cartFor($customer);
        $address = Address::query()->create($this->rawAddress($customer->id, ['is_default' => true, 'house_number' => '12 Rose Villa', 'street' => 'College Road']));

        return [$customer, $cart, $address];
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Address $address, int $total): array
    {
        return [
            'address_id' => $address->id,
            'delivery_date' => now('Asia/Kolkata')->addDays(3)->format('Y-m-d'),
            'slot_id' => DeliverySlot::query()->firstOrFail()->id,
            'payment_method' => 'cod',
            'expected_total_paise' => $total,
        ];
    }
}
