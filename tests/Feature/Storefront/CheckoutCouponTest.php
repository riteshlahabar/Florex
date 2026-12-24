<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Cart\Models\Cart;
use Florex\Customers\Models\Address;
use Florex\Customers\Models\User;
use Florex\Offers\Models\Coupon;
use Florex\Offers\Models\CouponRedemption;
use Florex\Orders\Actions\MarkOrderPaidAction;
use Florex\Orders\Models\Order;
use Illuminate\Testing\TestResponse;

/**
 * The coupon box on the website's checkout: the same rules the app uses, with
 * nothing the customer already chose lost on the way.
 */
class CheckoutCouponTest extends CheckoutTestCase
{
    private User $customer;

    private Cart $cart;

    private Address $address;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = $this->signIn();
        $this->cart = $this->cartFor($this->customer);
        $this->address = Address::query()->create($this->rawAddress($this->customer->id, ['is_default' => true]));
    }

    public function test_a_coupon_is_applied_ordered_with_once_and_released_on_cancel(): void
    {
        $coupon = Coupon::factory()->percent(10)->create(['code' => 'FLOWER10', 'per_user_limit' => 1]);

        $this->apply(' flower10 ')->assertRedirect(route('checkout').'#coupon')->assertSessionHasNoErrors();
        // 795 - 79.50 + 50 delivery.
        $this->get(route('checkout'))->assertOk()
            ->assertSee('FLOWER10')
            ->assertSee('Coupon discount')
            ->assertSee('name="expected_total_paise" value="76550"', false);
        $this->get(route('cart'))->assertOk()->assertSee('FLOWER10')->assertDontSee('Apply at checkout');

        $this->placeOrder($this->address, 76550)->assertSessionHasNoErrors();

        $order = Order::query()->sole();
        $this->assertSame([$coupon->id, 7950, 76550], [$order->coupon_id, $order->discount_paise->paise, $order->total_paise->paise]);
        $this->assertSame(1, CouponRedemption::query()->where('order_id', $order->id)->count());

        // Used once: refused for the next cart, until the order is cancelled.
        $this->lineOn($this->cart->refresh(), 1, 79500);
        $this->apply('FLOWER10')->assertSessionHasErrors(['coupon_code' => 'You have already used this coupon.']);
        app(MarkOrderPaidAction::class)->handle($order);
        $this->post(route('account.orders.cancel', $order->order_number));
        $this->apply('FLOWER10')->assertSessionHasNoErrors();
    }

    public function test_each_refusal_is_shown_inline_with_its_own_message(): void
    {
        Coupon::factory()->create(['code' => 'OLDONE', 'ends_at' => now()->subDay()]);
        Coupon::factory()->create(['code' => 'BIGONLY', 'min_order_paise' => 200000]);
        Coupon::factory()->create(['code' => 'GONE', 'usage_limit' => 0]);

        foreach ([
            'NOPE99' => 'Coupon NOPE99 is not valid.',
            'OLDONE' => 'This coupon has expired.',
            'BIGONLY' => 'this coupon needs a subtotal of ₹2,000.',
            'GONE' => 'This coupon has been fully claimed.',
            '' => 'Please enter a coupon code.',
        ] as $code => $message) {
            $this->apply((string) $code)->assertRedirect(route('checkout'));
            $this->get(route('checkout'))->assertOk()
                ->assertSee($message)
                ->assertSee('id="coupon_code-error"', false)
                ->assertSee('value="'.$code.'"', false);
        }

        $this->assertNull($this->cart->refresh()->coupon_id);
    }

    public function test_applying_and_removing_keep_everything_already_chosen(): void
    {
        Coupon::factory()->percent(10)->create(['code' => 'FLOWER10']);
        $office = Address::query()->create($this->rawAddress($this->customer->id, ['label' => 'Office']));
        $entered = [...$this->checkoutPayload($office, 84500), 'special_instructions' => 'Ring twice'];

        foreach (['checkout.coupon.store', 'checkout.coupon.destroy'] as $route) {
            $this->post(route($route), [...$entered, 'coupon_code' => 'FLOWER10'])->assertSessionHasNoErrors();

            $page = $this->get(route('checkout'))->assertOk()
                ->assertSee('name="delivery_date" form="place-order" value="'.$this->deliveryDate().'"', false)
                ->assertSee('value="'.$this->slotId().'" selected', false)
                ->assertSee('value="Ring twice"', false);
            $this->assertMatchesRegularExpression('/name="address_id"[^>]*value="'.$office->id.'"\s+checked/', (string) $page->getContent());
            $this->assertMatchesRegularExpression('/name="payment_method"[^>]*value="razorpay"\s+checked/', (string) $page->getContent());
        }

        $this->assertNull($this->cart->refresh()->coupon_id);
    }

    public function test_the_coupon_is_checked_again_when_the_order_is_placed(): void
    {
        $coupon = Coupon::factory()->percent(10)->create(['code' => 'FLOWER10']);
        $this->apply('FLOWER10');
        $coupon->update(['ends_at' => now()->subMinute()]);

        $this->from(route('checkout'))->placeOrder($this->address, 76550)->assertRedirect(route('checkout'));
        $this->get(route('checkout'))->assertOk()->assertSee('This coupon has expired.')->assertSee('Remove');
        $this->assertSame(0, Order::query()->count());
    }

    public function test_a_typed_but_unapplied_code_is_not_silently_ignored(): void
    {
        $this->post(route('checkout.store'), [...$this->checkoutPayload($this->address, 84500), 'coupon_code' => 'FLOWER10'])
            ->assertSessionHasErrors(['coupon_code' => 'Press Apply to use this coupon, or clear the box.']);

        $this->assertSame(0, Order::query()->count());
    }

    public function test_the_shown_total_is_the_charged_total_with_a_coupon_tax_and_free_delivery(): void
    {
        Coupon::factory()->percent(10)->create(['code' => 'FLOWER10']);
        $this->cart->items()->sole()->variant->product->forceFill(['tax_rate_bp' => 500])->save();
        $this->apply('FLOWER10');

        // Free delivery looks at the order after the discount: 715.50.
        foreach (['71550' => 75128, '71551' => 80128] as $threshold => $total) {
            $this->setSettings(['delivery.free_delivery_threshold_paise' => (string) $threshold]);
            $this->get(route('checkout'))->assertOk()->assertSee('name="expected_total_paise" value="'.$total.'"', false);
        }

        $this->placeOrder($this->address, 80128)->assertSessionHasNoErrors();
        $this->assertSame(80128, Order::query()->sole()->total_paise->paise);
    }

    private function apply(string $code): TestResponse
    {
        return $this->post(route('checkout.coupon.store'), [...$this->checkoutPayload($this->address, 84500), 'coupon_code' => $code]);
    }
}
