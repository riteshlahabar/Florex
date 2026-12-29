<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Admin\Models\AdminUser;
use Florex\Customers\Models\Address;
use Florex\Customers\Models\User;
use Florex\Orders\Actions\ExpireUnpaidOrdersAction;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Models\Order;
use Florex\Payments\Models\Payment;
use Tests\Support\FakeRazorpay;

/**
 * The website's payment step: Razorpay opens after placing, Pay now stays while
 * the order can be paid, and no unpaid order is ever thanked for.
 */
class PayOnWebsiteTest extends CheckoutTestCase
{
    private const string PAID_HEADING = 'your order has been received';

    public function test_placing_opens_the_payment_once_and_its_result_confirms_the_order(): void
    {
        [$order, $customer] = $this->place();
        $success = route('order.success', $order->order_number);

        $this->get($success)->assertOk()
            ->assertSee('Please complete your payment')
            ->assertSee('data-autostart', false)
            ->assertSee('js/razorpay-checkout.js', false)
            ->assertDontSee(self::PAID_HEADING)
            ->assertDontSee('THANK YOU');
        // A reload does not open it again.
        $this->get($success)->assertSee('PAY NOW')->assertDontSee('data-autostart', false);

        $opened = $this->postJson(route('account.orders.pay', $order->order_number))
            ->assertOk()
            ->assertJsonPath('data.payment.amount_paise', 84500)
            ->json('data.payment.razorpay_order_id');
        $payment = $this->razorpay->pay($opened);

        $this->actingAs($customer)->post(route('payments.verify'), [
            'razorpay_order_id' => $opened,
            'razorpay_payment_id' => $payment['id'],
            'razorpay_signature' => FakeRazorpay::signature($opened, $payment['id']),
        ])->assertRedirect($success);

        $this->assertSame(OrderStatus::Confirmed, $order->refresh()->status);
        $this->get($success)->assertSee(self::PAID_HEADING)->assertDontSee('PAY NOW')->assertDontSee('Test mode');
    }

    public function test_a_wrong_signature_comes_back_with_the_reason_and_pay_now(): void
    {
        [$order] = $this->place();
        $success = route('order.success', $order->order_number);

        $this->from($success)->followingRedirects()->post(route('payments.verify'), [
            'razorpay_order_id' => $order->payments()->sole()->razorpay_order_id,
            'razorpay_payment_id' => 'pay_Forged',
            'razorpay_signature' => 'nonsense',
        ])->assertOk()->assertSee('We could not verify this payment')->assertSee('PAY NOW')->assertDontSee('data-autostart', false);

        $this->assertSame(PaymentStatus::Pending, $order->refresh()->payment_status);
    }

    public function test_each_state_is_said_plainly_on_both_order_pages(): void
    {
        $customer = $this->signIn();
        $states = [
            [['payment_status' => PaymentStatus::Failed], 'Your payment did not go through', true],
            [['placed_at' => now()->subMinutes(16)], 'This order has expired', false],
            [['status' => OrderStatus::Expired], 'It was not paid in time', false],
            [['status' => OrderStatus::Expired, 'payment_status' => PaymentStatus::Paid], 'after the order had closed', false],
            [['status' => OrderStatus::Cancelled], 'This order was cancelled', false],
            [['status' => OrderStatus::Cancelled, 'payment_status' => PaymentStatus::RefundPending], 'Your refund is on its way', false],
        ];

        foreach ($states as [$state, $text, $payable]) {
            $order = Order::factory()->create(['user_id' => $customer->id, ...$state]);

            foreach (['order.success', 'account.orders.show'] as $page) {
                $response = $this->get(route($page, $order->order_number))->assertOk()->assertSee($text)->assertDontSee(self::PAID_HEADING);
                $payable ? $response->assertSee('PAY NOW') : $response->assertDontSee('PAY NOW');
            }
        }
    }

    public function test_only_the_owner_can_pay_from_the_website(): void
    {
        [$order] = $this->place();
        $verify = ['razorpay_order_id' => $order->payments()->sole()->razorpay_order_id, 'razorpay_payment_id' => 'pay_X', 'razorpay_signature' => 'x'];

        $this->actingAs(User::factory()->create());
        $this->post(route('account.orders.pay', $order->order_number))->assertNotFound();
        $this->post(route('payments.verify'), $verify)->assertNotFound();

        auth()->logout();
        $this->post(route('account.orders.pay', $order->order_number))->assertRedirect(route('login'));
        $this->post(route('payments.verify'), $verify)->assertRedirect(route('login'));
    }

    public function test_bypass_says_test_mode_at_checkout_on_the_order_and_to_staff(): void
    {
        config(['services.razorpay' => ['enabled' => false, 'bypass' => true]]);
        $customer = $this->signIn();
        $address = Address::query()->create($this->rawAddress($customer->id, ['is_default' => true]));
        $this->cartFor($customer);

        $this->get(route('checkout'))->assertOk()->assertSee('no money is taken');
        $this->placeOrder($address)->assertSessionHasNoErrors();
        $order = Order::query()->sole();
        $this->assertSame(OrderStatus::Confirmed, $order->status);
        $this->get(route('order.success', $order->order_number))
            ->assertOk()
            ->assertSee('No money was taken for this order')
            ->assertDontSee('PAY NOW');
        $this->get(route('account.orders.show', $order->order_number))
            ->assertOk()
            ->assertSee('<span>Payment</span><b>Paid</b>', false)
            ->assertSee('No money was taken for this order');

        // The refund of a test payment completes at once, and is said so.
        $this->followingRedirects()
            ->post(route('account.orders.cancel', $order->order_number))
            ->assertOk()
            ->assertSee('Your order has been cancelled.')
            ->assertDontSee('Your refund is pending')
            ->assertSee('<span>Payment</span><b>Refunded</b>', false);

        $this->actingAs(AdminUser::factory()->manager()->create(), 'admin')
            ->get(route('admin.orders.show', $order->order_number))
            ->assertOk()
            ->assertSee('Test payment - no money taken')
            ->assertDontSee('Online payment</strong>', false);
    }

    public function test_the_timeline_of_an_order_never_paid_does_not_say_it_waits_for_florex(): void
    {
        $florex = 'Order received - awaiting FLOREX confirmation';
        [$order] = $this->place();
        $page = route('account.orders.show', $order->order_number);

        $this->get($page)->assertOk()
            ->assertSee('<strong>Awaiting payment</strong>', false)
            ->assertSee('<span>Payment</span><b>Payment pending</b>', false)
            ->assertDontSee($florex)
            ->assertDontSee('Test mode');

        $this->travel(16)->minutes();
        app(ExpireUnpaidOrdersAction::class)->handle();
        $this->get($page)->assertSee('<strong>Awaiting payment</strong>', false)->assertDontSee($florex);

        // The history itself keeps the status, and a paid order its wording.
        $this->assertSame('awaiting_confirmation', $order->statusHistory()->oldest('id')->first()->to_status);
        $order->forceFill(['status' => OrderStatus::Confirmed, 'payment_status' => PaymentStatus::Paid])->save();
        $this->get($page)->assertSee($florex)->assertDontSee('<strong>Awaiting payment</strong>', false);
    }

    public function test_the_admin_payment_box_lists_only_money_received(): void
    {
        $order = Order::factory()->create();
        Payment::factory()->create(['order_id' => $order->id]);

        $this->actingAs(AdminUser::factory()->manager()->create(), 'admin')
            ->get(route('admin.orders.show', $order->order_number))
            ->assertOk()
            ->assertDontSee('<strong>Online payment', false);
    }

    public function test_the_content_security_policy_allows_razorpay_and_nothing_wider(): void
    {
        $policy = (string) $this->get('/')->headers->get('Content-Security-Policy');

        foreach (['script-src' => 'https://checkout.razorpay.com', 'frame-src' => 'https://api.razorpay.com', 'connect-src' => 'https://lumberjack.razorpay.com'] as $directive => $host) {
            $this->assertMatchesRegularExpression('#'.$directive.' [^;]*'.preg_quote($host, '#').'( |;|$)#', $policy);
        }

        // Google Analytics names its hosts with a wildcard; nothing else may.
        preg_match_all('#\S*\*\S*#', str_replace(';', ' ', $policy), $wildcards);
        $google = ['https://*.googletagmanager.com', 'https://*.google-analytics.com', 'https://*.analytics.google.com'];
        $this->assertSame([], array_values(array_diff($wildcards[0], $google)));
    }

    /**
     * @return array{0: Order, 1: User}
     */
    private function place(): array
    {
        $customer = $this->signIn();
        $this->cartFor($customer);
        $address = Address::query()->create($this->rawAddress($customer->id, ['is_default' => true]));
        $this->placeOrder($address)->assertSessionHasNoErrors();

        return [Order::query()->sole(), $customer];
    }
}
