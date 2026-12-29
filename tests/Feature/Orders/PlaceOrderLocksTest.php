<?php

declare(strict_types=1);

namespace Tests\Feature\Orders;

use Florex\Catalog\Models\ProductVariant;
use Florex\Customers\Models\User;
use Florex\Delivery\Models\SlotBooking;
use Florex\Offers\Models\Coupon;
use Florex\Offers\Models\CouponRedemption;
use Florex\Orders\Actions\PlaceOrderAction;
use Florex\Orders\Data\PlaceOrderData;
use Illuminate\Support\Facades\DB;
use Tests\Feature\DomainTestCase;

/**
 * Two customers ordering at the same moment. SQLite cannot run them side by
 * side, so this checks the order of the queries that keeps MySQL right: it was
 * found on MySQL, where 8 customers shared the last 2 uses of a coupon.
 */
class PlaceOrderLocksTest extends DomainTestCase
{
    public function test_the_coupon_is_held_first_and_stock_before_the_items(): void
    {
        config(['services.razorpay.enabled' => true, 'services.razorpay.key_id' => 'rzp_test_fake', 'services.razorpay.key_secret' => 'fake-secret']);
        $user = User::factory()->create();
        $slot = $this->slot(capacity: 5);
        $variant = ProductVariant::factory()->pricedAt(79500)->create();
        $this->serviceablePincode('422001', 5000);
        Coupon::factory()->create(['code' => 'LAST', 'usage_limit' => 1]);
        $cart = $this->cartWith($variant, 1, $user->id);

        $queries = [];
        DB::listen(function ($query) use (&$queries): void {
            $queries[] = $query->sql;
        });

        app(PlaceOrderAction::class)->handle($cart, new PlaceOrderData(
            userId: $user->id, cartId: 0, deliveryDate: $this->bookableDate(), deliverySlotId: $slot->id,
            recipientName: 'Priya Deshmukh', recipientPhone: '9876543210', pincode: '422001', area: 'College Road',
            landmark: null, fullAddress: '12 Rose Villa, College Road, Nashik', couponCode: 'last',
        ));

        $held = $this->position($queries, '/^select \* from "coupons" where "code" = \? and \("usage_limit"/');
        $this->assertLessThan($this->position($queries, '/"service_pincodes"/'), $held);
        $this->assertLessThan($this->position($queries, '/count\(\*\).*"coupon_redemptions"/'), $held);
        $this->assertLessThan($this->position($queries, '/^insert into "order_items"/'), $this->position($queries, '/^update "product_variants"/'));
        $this->assertSame(1, CouponRedemption::query()->count());
        $this->assertSame(1, SlotBooking::query()->sole()->booked_count);
    }

    /**
     * @param  array<int, string>  $queries
     */
    private function position(array $queries, string $pattern): int
    {
        $found = array_key_first(preg_grep($pattern, $queries) ?: []);
        $this->assertNotNull($found, "No query matched {$pattern}.");

        return $found;
    }
}
