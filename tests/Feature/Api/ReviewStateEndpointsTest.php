<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use Florex\Catalog\Actions\SubmitReviewAction;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Florex\Customers\Models\User;
use Florex\Orders\Models\Order;
use Illuminate\Support\Facades\DB;

/**
 * What the app needs to show "Write a review" or "Review submitted" after a
 * restart: `my_review_status` on the product detail, and `product_slug` /
 * `is_reviewed` on every order item.
 */
class ReviewStateEndpointsTest extends ApiTestCase
{
    public function test_a_guest_gets_a_null_review_status(): void
    {
        Product::factory()->create(['slug' => 'red-rose-bouquet']);

        $this->getJson($this->url('products/red-rose-bouquet'))
            ->assertOk()
            ->assertJsonPath('data.my_review_status', null);
    }

    public function test_a_signed_in_caller_sees_their_own_review_status(): void
    {
        [$user, $token] = $this->customerWithToken();
        $product = Product::factory()->create(['slug' => 'red-rose-bouquet']);

        $this->asCustomer($token, 'GET', 'products/red-rose-bouquet')
            ->assertOk()
            ->assertJsonPath('data.my_review_status', null);

        app(SubmitReviewAction::class)->handle($product, $user, 5);

        $this->asCustomer($token, 'GET', 'products/red-rose-bouquet')
            ->assertOk()
            ->assertJsonPath('data.my_review_status', 'pending');
    }

    public function test_someone_elses_review_is_not_reported_as_mine(): void
    {
        [, $token] = $this->customerWithToken();
        $product = Product::factory()->create(['slug' => 'red-rose-bouquet']);
        app(SubmitReviewAction::class)->handle($product, User::factory()->create(), 5);

        $this->asCustomer($token, 'GET', 'products/red-rose-bouquet')
            ->assertJsonPath('data.my_review_status', null);
    }

    public function test_order_items_carry_the_product_slug_and_reviewed_flag(): void
    {
        [$user, $token] = $this->customerWithToken();
        [$reviewed, $notReviewed] = [$this->product('white-lily-bunch'), $this->product('orchid-stem')];
        $order = $this->deliveredOrder($user, [$reviewed, $notReviewed]);
        app(SubmitReviewAction::class)->handle($reviewed->product, $user, 4);

        $this->asCustomer($token, 'GET', 'orders/'.$order->order_number)
            ->assertOk()
            ->assertJsonPath('data.items.0.product_slug', 'white-lily-bunch')
            ->assertJsonPath('data.items.0.is_reviewed', true)
            ->assertJsonPath('data.items.1.product_slug', 'orchid-stem')
            ->assertJsonPath('data.items.1.is_reviewed', false);

        $this->asCustomer($token, 'GET', 'orders')
            ->assertOk()
            ->assertJsonPath('data.0.items.0.product_slug', 'white-lily-bunch')
            ->assertJsonPath('data.0.items.0.is_reviewed', true);
    }

    public function test_the_order_list_query_count_does_not_grow_with_items(): void
    {
        [$user, $token] = $this->customerWithToken();
        $this->deliveredOrder($user, [$this->product('a-one')]);

        // Warm-up: the first call of a test also writes the token's last-used time.
        $this->asCustomer($token, 'GET', 'orders')->assertOk();
        $few = $this->countQueries(fn () => $this->asCustomer($token, 'GET', 'orders')->assertOk());

        $this->deliveredOrder($user, [$this->product('b-one'), $this->product('b-two'), $this->product('b-three')]);
        $this->deliveredOrder($user, [$this->product('c-one'), $this->product('c-two')]);

        $many = $this->countQueries(fn () => $this->asCustomer($token, 'GET', 'orders')->assertOk());

        $this->assertSame($few, $many, "Order list ran {$many} queries for 3 orders, {$few} for 1.");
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

    private function product(string $slug): ProductVariant
    {
        $product = Product::factory()->create(['slug' => $slug]);

        return ProductVariant::factory()->create(['product_id' => $product->id]);
    }

    /**
     * @param  array<int, ProductVariant>  $variants
     */
    private function deliveredOrder(User $user, array $variants): Order
    {
        $order = Order::factory()->delivered()->create(['user_id' => $user->id]);

        foreach ($variants as $variant) {
            $order->items()->create([
                'product_variant_id' => $variant->id,
                'product_name' => $variant->product->name,
                'variant_name' => $variant->name,
                'sku' => $variant->sku,
                'quantity' => 1,
                'unit_price_paise' => $variant->price_paise->paise,
                'line_total_paise' => $variant->price_paise->paise,
            ]);
        }

        return $order;
    }
}
