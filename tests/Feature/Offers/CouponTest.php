<?php

declare(strict_types=1);

namespace Tests\Feature\Offers;

use App\Support\Money;
use Florex\Customers\Models\User;
use Florex\Offers\Actions\RedeemCouponAction;
use Florex\Offers\Actions\ReleaseCouponRedemptionAction;
use Florex\Offers\Actions\ValidateCouponAction;
use Florex\Offers\Exceptions\CouponInvalidException;
use Florex\Offers\Models\Coupon;
use Florex\Offers\Models\CouponRedemption;
use Florex\Orders\Models\Order;
use Tests\Feature\DomainTestCase;

/**
 * Coupon validity and discount maths. All integer paise, rounding down, so a
 * discount can never exceed its cap or the subtotal by a paisa.
 */
class CouponTest extends DomainTestCase
{
    private ValidateCouponAction $validate;

    protected function setUp(): void
    {
        parent::setUp();

        $this->validate = app(ValidateCouponAction::class);
    }

    public function test_a_percent_coupon_discounts_that_percentage(): void
    {
        $coupon = Coupon::factory()->percent(10)->create(['code' => 'FLOWER10']);

        $evaluation = $this->validate->handle('FLOWER10', Money::fromPaise(100000), null);

        $this->assertSame($coupon->id, $evaluation->coupon->id);
        $this->assertSame(10000, $evaluation->discount->paise);
    }

    /**
     * Coupons have no maximum-discount cap (owner, 18-12-2026): half of a
     * large order is the full half.
     */
    public function test_a_percent_discount_has_no_cap(): void
    {
        Coupon::factory()->percent(50)->create(['code' => 'HALF']);

        $evaluation = $this->validate->handle('HALF', Money::fromPaise(100000), null);

        $this->assertSame(50000, $evaluation->discount->paise);
    }

    public function test_a_percent_discount_rounds_down_to_the_paisa(): void
    {
        Coupon::factory()->percent(33)->create(['code' => 'THIRD']);

        // 33% of 101 paise is 33.33 paise.
        $evaluation = $this->validate->handle('THIRD', Money::fromPaise(101), null);

        $this->assertSame(33, $evaluation->discount->paise);
    }

    public function test_a_fixed_coupon_discounts_that_amount(): void
    {
        Coupon::factory()->fixed(15000)->create(['code' => 'FLAT150']);

        $evaluation = $this->validate->handle('FLAT150', Money::fromPaise(100000), null);

        $this->assertSame(15000, $evaluation->discount->paise);
    }

    public function test_a_fixed_discount_never_exceeds_the_subtotal(): void
    {
        Coupon::factory()->fixed(150000)->create(['code' => 'FLAT1500']);

        $evaluation = $this->validate->handle('FLAT1500', Money::fromPaise(50000), null);

        $this->assertSame(50000, $evaluation->discount->paise);
    }

    public function test_an_unknown_code_is_refused(): void
    {
        $this->expectException(CouponInvalidException::class);

        $this->validate->handle('NOPE', Money::fromPaise(100000), null);
    }

    public function test_an_inactive_coupon_is_refused(): void
    {
        Coupon::factory()->inactive()->create(['code' => 'OFF']);

        $this->expectException(CouponInvalidException::class);

        $this->validate->handle('OFF', Money::fromPaise(100000), null);
    }

    public function test_an_expired_coupon_is_refused(): void
    {
        Coupon::factory()->expired()->create(['code' => 'OLD']);

        $this->expectException(CouponInvalidException::class);

        $this->validate->handle('OLD', Money::fromPaise(100000), null);
    }

    public function test_a_coupon_that_has_not_started_is_refused(): void
    {
        Coupon::factory()->create([
            'code' => 'SOON',
            'starts_at' => now()->addWeek(),
        ]);

        $this->expectException(CouponInvalidException::class);

        $this->validate->handle('SOON', Money::fromPaise(100000), null);
    }

    public function test_a_subtotal_below_the_minimum_is_refused(): void
    {
        Coupon::factory()->create(['code' => 'BIG', 'min_order_paise' => 200000]);

        $this->expectException(CouponInvalidException::class);

        $this->validate->handle('BIG', Money::fromPaise(199900), null);
    }

    public function test_a_subtotal_exactly_at_the_minimum_qualifies(): void
    {
        Coupon::factory()->percent(10)->create(['code' => 'BIG', 'min_order_paise' => 200000]);

        $evaluation = $this->validate->handle('BIG', Money::fromPaise(200000), null);

        $this->assertSame(20000, $evaluation->discount->paise);
    }

    public function test_the_overall_usage_limit_is_enforced(): void
    {
        $coupon = Coupon::factory()->create(['code' => 'ONCE', 'usage_limit' => 1]);
        $this->redeem($coupon, User::factory()->create()->id);

        $this->expectException(CouponInvalidException::class);

        $this->validate->handle('ONCE', Money::fromPaise(100000), User::factory()->create()->id);
    }

    public function test_the_per_user_limit_is_enforced_per_user(): void
    {
        $coupon = Coupon::factory()->create(['code' => 'ONEEACH', 'per_user_limit' => 1]);
        $user = User::factory()->create();
        $this->redeem($coupon, $user->id);

        // A different customer may still use it.
        $this->assertNotNull($this->validate->handle('ONEEACH', Money::fromPaise(100000), User::factory()->create()->id));

        $this->expectException(CouponInvalidException::class);

        $this->validate->handle('ONEEACH', Money::fromPaise(100000), $user->id);
    }

    public function test_releasing_a_redemption_gives_the_use_back(): void
    {
        $coupon = Coupon::factory()->create(['code' => 'ONCE', 'usage_limit' => 1]);
        $order = $this->redeem($coupon, User::factory()->create()->id);

        app(ReleaseCouponRedemptionAction::class)->handle($order->id);

        $this->assertSame(0, CouponRedemption::query()->count());
        $this->assertNotNull($this->validate->handle('ONCE', Money::fromPaise(100000), null));
    }

    private function redeem(Coupon $coupon, int $userId): Order
    {
        $order = Order::factory()->create(['user_id' => $userId]);

        app(RedeemCouponAction::class)->handle(
            $coupon->id,
            $userId,
            $order->id,
            Money::fromPaise(10000)
        );

        return $order;
    }
}
