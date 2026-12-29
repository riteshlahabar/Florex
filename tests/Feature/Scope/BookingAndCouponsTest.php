<?php

declare(strict_types=1);

namespace Tests\Feature\Scope;

use App\Support\Dates;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Florex\Cart\Actions\AddToCartAction;
use Florex\Cart\Actions\ApplyCouponAction;
use Florex\Cart\Actions\CalculateCartTotalsAction;
use Florex\Cart\Models\Cart;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Florex\Customers\Models\User;
use Florex\Delivery\Actions\LoadBookingRulesAction;
use Florex\Delivery\Data\DeliveryLimits;
use Florex\Delivery\Data\ProductDeliveryLimit;
use Florex\Delivery\Enums\DateRule;
use Florex\Delivery\Models\DeliverySlotClosure;
use Florex\Offers\Exceptions\CouponInvalidException;
use Florex\Offers\Models\Coupon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\DomainTestCase;
use Throwable;

/**
 * Points 19 to 21: minimum quantity and step, when a delivery can be booked, and
 * what a coupon covers.
 */
class BookingAndCouponsTest extends DomainTestCase
{
    public function test_the_cutoff_moves_the_first_day_on(): void
    {
        $this->setSettings(['delivery.order_cutoff_time' => '17:00']);
        $tomorrow = Dates::today()->addDay();

        $this->travelTo(Dates::today()->setTime(16, 59));
        $this->assertTrue($this->bookable($tomorrow));
        $this->travelTo(Dates::today()->setTime(17, 1));
        $this->assertFalse($this->bookable($tomorrow));
        $this->assertTrue($this->bookable($tomorrow->addDay()));
    }

    public function test_a_weekday_switched_off_is_not_offered(): void
    {
        $day = Dates::today()->addDays(3);
        $this->setSettings(['delivery.day_'.strtolower($day->englishDayOfWeek) => '0']);

        $this->assertFalse($this->bookable($day));
        $this->assertTrue($this->bookable($day->addDay()));
    }

    public function test_a_product_with_a_lead_time_or_its_own_dates_limits_the_whole_cart(): void
    {
        $day = Dates::today()->addDays(3);
        $slow = new DeliveryLimits([$this->limit(leadTimeDays: 5)]);
        $this->assertFalse($this->bookable($day, $slow));
        $this->assertTrue($this->bookable(Dates::today()->addDays(6), $slow));

        $only = new DeliveryLimits([$this->limit(rule: DateRule::Only, dates: [$day->format('Y-m-d')])]);
        $this->assertTrue($this->bookable($day, $only));
        $this->assertFalse($this->bookable($day->addDay(), $only));

        $except = new DeliveryLimits([$this->limit(rule: DateRule::Except, dates: [$day->format('Y-m-d')])]);
        $this->assertFalse($this->bookable($day, $except));

        $none = new DeliveryLimits([$this->limit(rule: DateRule::Only, dates: [$day->format('Y-m-d')]), $this->limit(rule: DateRule::Only, dates: [$day->addDay()->format('Y-m-d')])]);
        $this->assertFalse($this->bookable($day, $none));
        $this->assertFalse($this->bookable($day->addDay(), $none));
    }

    public function test_one_slot_closed_on_one_date_leaves_the_others_open(): void
    {
        $day = Dates::today()->addDays(3);
        [$closed, $open] = [$this->slot(), $this->slot()];
        DeliverySlotClosure::query()->create(['date' => $day->format('Y-m-d'), 'delivery_slot_id' => $closed->id]);
        $rules = app(LoadBookingRulesAction::class)->handle(DeliveryLimits::none(), $day);

        $this->assertNotNull($rules->slotRefusal($closed, $day));
        $this->assertNull($rules->slotRefusal($open, $day));
        $next = app(LoadBookingRulesAction::class)->handle(DeliveryLimits::none(), $day->addDay());
        $this->assertNull($next->slotRefusal($closed, $day->addDay()));
    }

    #[DataProvider('quantities')]
    public function test_the_cart_keeps_to_the_minimum_and_the_step(int $asked, bool $allowed): void
    {
        $variant = ProductVariant::factory()->create(['min_quantity' => 10, 'quantity_step' => 5]);
        $cart = Cart::factory()->create(['user_id' => User::factory()->create()->id]);

        try {
            $line = app(AddToCartAction::class)->handle($cart, $variant->id, $asked);
            $this->assertSame(0, ($line->quantity - 10) % 5);
            $this->assertGreaterThanOrEqual(10, $line->quantity);
            $this->assertTrue($allowed, "{$asked} became {$line->quantity}");
        } catch (Throwable $e) {
            $this->assertFalse($allowed, "{$asked}: ".$e->getMessage());
        }
    }

    /**
     * @return array<string, array{int, bool}>
     */
    public static function quantities(): array
    {
        return ['minimum' => [10, true], 'one step up' => [15, true], 'below' => [5, false], 'between steps' => [12, false]];
    }

    public function test_a_coupon_for_one_category_discounts_only_its_products(): void
    {
        [$cart, $roses] = $this->mixedCart();
        $this->coupon(['applies_to' => 'category', 'scope_config' => ['category_ids' => [$roses->category_id]]]);

        app(ApplyCouponAction::class)->handle($cart, 'SAVE10');
        $this->assertSame(10000, app(CalculateCartTotalsAction::class)->handle($cart->fresh())->discount->paise);
    }

    public function test_a_coupon_for_one_product_looks_at_its_minimum_on_that_product_only(): void
    {
        [$cart, $roses] = $this->mixedCart();
        $coupon = $this->coupon(['applies_to' => 'manual', 'scope_config' => ['product_ids' => [$roses->id]], 'min_order_paise' => 150000]);

        $this->assertRefused($cart);
        $coupon->update(['min_order_paise' => 100000]);
        app(ApplyCouponAction::class)->handle($cart, 'SAVE10');
        $this->assertSame(10000, app(CalculateCartTotalsAction::class)->handle($cart->fresh())->discount->paise);
    }

    public function test_a_coupon_is_refused_for_another_group_a_draft_or_products_not_covered(): void
    {
        [$cart] = $this->mixedCart();
        $coupon = $this->coupon(['customer_type' => 'business']);
        $this->assertRefused($cart);

        $coupon->update(['customer_type' => null, 'is_draft' => true]);
        $this->assertRefused($cart);

        $coupon->update(['is_draft' => false, 'applies_to' => 'manual', 'scope_config' => ['product_ids' => [Product::factory()->create()->id]]]);
        $this->assertRefused($cart);
    }

    public function test_a_coupon_that_does_not_combine_skips_products_on_offer(): void
    {
        [$cart, $roses] = $this->mixedCart();
        $roses->variants()->update(['mrp_paise' => 120000]);
        $this->coupon(['combines_with_offers' => false]);

        app(ApplyCouponAction::class)->handle($cart->fresh(), 'SAVE10');
        // Lilies only: roses already have an offer price.
        $this->assertSame(5000, app(CalculateCartTotalsAction::class)->handle($cart->fresh())->discount->paise);
    }

    /**
     * Roses for 1,000 rupees and lilies for 500, neither on offer.
     *
     * @return array{Cart, Product}
     */
    private function mixedCart(): array
    {
        $cart = Cart::factory()->create(['user_id' => User::factory()->create()->id]);
        $products = [];

        foreach ([100000, 50000] as $price) {
            $product = Product::factory()->create(['category_id' => Category::factory()->create()->id]);
            $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'price_paise' => $price, 'mrp_paise' => $price]);
            app(AddToCartAction::class)->handle($cart, $variant->id, 1);
            $products[] = $product;
        }

        return [$cart->fresh(), $products[0]];
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function coupon(array $values): Coupon
    {
        return Coupon::factory()->percent(10)->create(['code' => 'SAVE10', ...$values]);
    }

    private function assertRefused(Cart $cart): void
    {
        try {
            app(ApplyCouponAction::class)->handle($cart->fresh(), 'SAVE10');
        } catch (CouponInvalidException) {
            $this->assertTrue(app(CalculateCartTotalsAction::class)->handle($cart->fresh())->discount->equals(Money::zero()));

            return;
        }

        $this->fail('The coupon was accepted.');
    }

    private function bookable(CarbonImmutable $date, ?DeliveryLimits $limits = null): bool
    {
        return app(LoadBookingRulesAction::class)->handle($limits ?? DeliveryLimits::none(), $date)->dateRefusal($date) === null;
    }

    /**
     * @param  array<int, string>  $dates
     */
    private function limit(int $leadTimeDays = 0, DateRule $rule = DateRule::Any, array $dates = []): ProductDeliveryLimit
    {
        return new ProductDeliveryLimit('Lilies', $leadTimeDays, $rule, $dates);
    }
}
