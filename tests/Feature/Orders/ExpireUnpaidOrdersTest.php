<?php

declare(strict_types=1);

namespace Tests\Feature\Orders;

use App\Support\Money;
use Florex\Delivery\Models\SlotBooking;
use Florex\Offers\Actions\RedeemCouponAction;
use Florex\Offers\Models\Coupon;
use Florex\Offers\Models\CouponRedemption;
use Florex\Orders\Actions\ExpireUnpaidOrdersAction;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Models\Order;
use Tests\Feature\DomainTestCase;

/**
 * Unpaid online orders expire after the payment window (15 minutes by
 * default), giving back their slot place and coupon use while the order row
 * stays for the record.
 */
class ExpireUnpaidOrdersTest extends DomainTestCase
{
    public function test_an_order_unpaid_past_the_window_expires_and_releases_its_holds(): void
    {
        $order = $this->unpaidOrder(minutesAgo: 16);

        $this->assertSame(1, app(ExpireUnpaidOrdersAction::class)->handle());

        $order->refresh();
        $this->assertSame(OrderStatus::Expired, $order->status);
        $this->assertSame(PaymentStatus::Pending, $order->payment_status);
        $this->assertNotNull($order->expired_at);
        $this->assertSame(0, SlotBooking::query()->firstOrFail()->booked_count);
        $this->assertSame(0, CouponRedemption::query()->count());
        $this->assertSame(
            OrderStatus::Expired->value,
            $order->statusHistory()->latest('id')->firstOrFail()->to_status,
        );
    }

    public function test_an_order_inside_the_window_is_left_alone(): void
    {
        $order = $this->unpaidOrder(minutesAgo: 10);

        $this->assertSame(0, app(ExpireUnpaidOrdersAction::class)->handle());
        $this->assertSame(OrderStatus::AwaitingConfirmation, $order->refresh()->status);
        $this->assertSame(1, SlotBooking::query()->firstOrFail()->booked_count);
    }

    public function test_a_failed_attempt_still_expires_and_keeps_failed_as_its_payment_status(): void
    {
        $order = $this->unpaidOrder(minutesAgo: 20);
        $order->forceFill(['payment_status' => PaymentStatus::Failed])->save();

        app(ExpireUnpaidOrdersAction::class)->handle();

        $this->assertSame(OrderStatus::Expired, $order->refresh()->status);
        $this->assertSame(PaymentStatus::Failed, $order->payment_status);
    }

    public function test_orders_that_are_no_longer_unpaid_are_never_expired(): void
    {
        $confirmed = $this->unpaidOrder(minutesAgo: 60);
        $confirmed->forceFill(['status' => OrderStatus::Confirmed, 'payment_status' => PaymentStatus::Paid])->save();

        $this->assertSame(0, app(ExpireUnpaidOrdersAction::class)->handle());
        $this->assertSame(OrderStatus::Confirmed, $confirmed->refresh()->status);
    }

    public function test_running_twice_releases_the_slot_only_once(): void
    {
        $this->unpaidOrder(minutesAgo: 30);
        SlotBooking::query()->firstOrFail()->forceFill(['booked_count' => 2])->save();

        app(ExpireUnpaidOrdersAction::class)->handle();
        $this->assertSame(0, app(ExpireUnpaidOrdersAction::class)->handle());

        $this->assertSame(1, SlotBooking::query()->firstOrFail()->booked_count);
    }

    public function test_the_window_is_an_admin_setting(): void
    {
        $this->setSettings([ExpireUnpaidOrdersAction::WINDOW_SETTING => '30']);
        $order = $this->unpaidOrder(minutesAgo: 20);

        app(ExpireUnpaidOrdersAction::class)->handle();

        $this->assertSame(OrderStatus::AwaitingConfirmation, $order->refresh()->status);
    }

    public function test_the_command_runs_the_expiry(): void
    {
        $order = $this->unpaidOrder(minutesAgo: 16);

        $this->artisan('florex:orders:expire-unpaid')
            ->expectsOutput('Expired 1 unpaid order(s).')
            ->assertSuccessful();

        $this->assertSame(OrderStatus::Expired, $order->refresh()->status);
    }

    private function unpaidOrder(int $minutesAgo): Order
    {
        $slot = $this->slot(capacity: 5);
        $order = Order::factory()->create([
            'delivery_slot_id' => $slot->id,
            'placed_at' => now()->subMinutes($minutesAgo),
        ]);

        SlotBooking::query()->create([
            'date' => $order->delivery_date->format('Y-m-d'),
            'delivery_slot_id' => $slot->id,
            'booked_count' => 1,
        ]);

        $coupon = Coupon::factory()->create();
        app(RedeemCouponAction::class)->handle($coupon->id, $order->user_id, $order->id, Money::fromPaise(5000));

        return $order;
    }
}
