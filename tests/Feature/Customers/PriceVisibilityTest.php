<?php

declare(strict_types=1);

namespace Tests\Feature\Customers;

use Florex\Cart\Models\Cart;
use Florex\Cart\Models\CartItem;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Florex\Customers\Enums\ApprovalStatus;
use Florex\Customers\Models\User;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Storefront\StorefrontTestCase;

/**
 * No price leaves the server for anyone but an approved customer: not in a
 * page, not in the API, not through a price sort, and not through the cart.
 */
class PriceVisibilityTest extends StorefrontTestCase
{
    private Product $product;

    private ProductVariant $variant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->product = Product::factory()->create(['name' => 'Zz Roses', 'slug' => 'zz-roses', 'category_id' => Category::factory()->create(['slug' => 'zz-cat'])->id]);
        $this->variant = ProductVariant::factory()->for($this->product)->create(['price_paise' => 73700, 'mrp_paise' => 98300, 'is_default' => true]);
        ProductVariant::factory()->for($this->product)->create(['price_paise' => 74100, 'is_default' => false]);
    }

    /**
     * @return array<string, array{ApprovalStatus|null}>
     */
    public static function callersWithoutPrices(): array
    {
        return [
            'guest' => [null],
            'pending' => [ApprovalStatus::Pending],
            'information requested' => [ApprovalStatus::InfoRequested],
            'rejected' => [ApprovalStatus::Rejected],
            'suspended' => [ApprovalStatus::Suspended],
        ];
    }

    #[DataProvider('callersWithoutPrices')]
    public function test_no_page_or_api_answer_carries_a_price(?ApprovalStatus $status): void
    {
        $customer = $status === null ? null : User::factory()->approval($status)->create();

        if ($customer !== null) {
            $customer->wishlistItems()->create(['product_id' => $this->product->id]);
            $this->actingAs($customer);
            $this->assertNoPrice($this->get('/account/wishlist'));
        }

        foreach (['/shop', '/search?q=Zz', '/category/zz-cat', '/product/zz-roses'] as $page) {
            $this->assertNoPrice($this->get($page)->assertSee('Zz Roses'));
        }

        $this->app['auth']->forgetGuards();
        $headers = $customer === null ? [] : ['Authorization' => 'Bearer '.$customer->createToken('t')->plainTextToken];

        foreach (['products', 'search?q=Zz', 'products/zz-roses', 'products/zz-roses/related', 'content/home'] as $path) {
            $this->assertNoPrice($this->getJson('/api/v1/'.$path, $headers));
        }

        $this->getJson('/api/v1/products', $headers)
            ->assertJsonPath('data.0.price', null)
            ->assertJsonPath('data.0.mrp', null)
            ->assertJsonPath('data.0.discount_percent', 0)
            ->assertJsonPath('data.0.is_available', true);
    }

    #[DataProvider('callersWithoutPrices')]
    public function test_the_cart_checkout_and_quote_are_closed(?ApprovalStatus $status): void
    {
        $customer = $status === null ? null : User::factory()->approval($status)->create();
        $cart = Cart::factory()->create(['user_id' => $customer?->id, 'session_token' => $customer === null ? str_repeat('g', 40) : null]);
        CartItem::factory()->create(['cart_id' => $cart->id, 'product_variant_id' => $this->variant->id, 'unit_price_paise' => 73700]);

        if ($customer !== null) {
            $this->actingAs($customer);
        }

        $elsewhere = route($customer === null ? 'login' : 'account.dashboard');
        $this->get('/cart')->assertRedirect($elsewhere);
        $this->get('/checkout')->assertRedirect($elsewhere);
        $this->post('/cart', ['variant_id' => $this->variant->id, 'quantity' => 1])->assertRedirect($elsewhere);
        $this->post('/checkout', [])->assertRedirect($elsewhere);
        $this->post('/checkout/coupon', ['code' => 'ANY'])->assertRedirect($elsewhere);

        $this->app['auth']->forgetGuards();
        $headers = $customer === null ? [] : ['Authorization' => 'Bearer '.$customer->createToken('t')->plainTextToken];
        [$http, $code] = $customer === null ? [401, 'UNAUTHENTICATED'] : [403, 'APPROVAL_REQUIRED'];

        foreach ([['GET', 'cart'], ['POST', 'cart/items'], ['POST', 'cart/coupon'], ['POST', 'cart/merge'], ['POST', 'orders/quote'], ['POST', 'orders']] as [$method, $path]) {
            $this->json($method, '/api/v1/'.$path, [], $headers)->assertStatus($http)->assertJsonPath('error.code', $code);
        }

        $this->assertSame(1, CartItem::query()->count());
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_a_price_sort_or_range_tells_an_unapproved_visitor_nothing(): void
    {
        $dear = Product::factory()->create(['name' => 'Zz Dear', 'sort_order' => 0, 'is_featured' => true]);
        ProductVariant::factory()->for($dear)->create(['price_paise' => 990000]);

        $featured = $this->getJson('/api/v1/products')->json('data.*.id');

        $this->assertSame($featured, $this->getJson('/api/v1/products?sort=price-low')->json('data.*.id'));
        $this->assertSame($featured, $this->getJson('/api/v1/products?min_paise=900000')->json('data.*.id'));
        $this->get('/shop')->assertDontSee('value="price-low"', false);
    }

    public function test_an_approved_customer_sees_prices(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/product/zz-roses')->assertSee('₹737')->assertSee('ADD TO CART');
        $this->get('/shop')->assertSee('₹737');
    }

    private function assertNoPrice(TestResponse $response): void
    {
        $response->assertOk();

        foreach (['737', '983', '741'] as $figure) {
            $this->assertDoesNotMatchRegularExpression('/(₹|"display":"[^"]*|"paise":)'.$figure.'/u', $response->getContent());
        }
    }
}
