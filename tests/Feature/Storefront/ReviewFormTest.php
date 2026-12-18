<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Catalog\Actions\SubmitReviewAction;
use Florex\Catalog\Enums\ReviewStatus;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Florex\Catalog\Models\Review;
use Florex\Customers\Models\User;
use Florex\Orders\Models\Order;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

/**
 * The product page "Write a review" form: POST /product/{slug}/reviews.
 *
 * It delegates to SubmitReviewAction, the Action the API calls, so these
 * tests prove the web door reaches the same rules: pending until approved,
 * verified only from a delivered order, one review per customer per product.
 */
class ReviewFormTest extends StorefrontTestCase
{
    private Product $product;

    private ProductVariant $variant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->product = Product::factory()->create(['slug' => 'red-rose-bouquet', 'is_active' => true]);
        $this->variant = ProductVariant::factory()->create(['product_id' => $this->product->id]);
    }

    public function test_a_signed_in_customer_sees_the_form_with_a_required_rating(): void
    {
        $this->signIn();

        $this->get('/product/red-rose-bouquet')
            ->assertOk()
            ->assertSee('id="write-review"', false)
            ->assertSee('Write a review')
            ->assertSee(route('product.review.store', 'red-rose-bouquet'), false)
            ->assertSee('name="rating"', false)
            ->assertSee('required-mark', false)
            ->assertSee('name="body"', false);
    }

    public function test_a_guest_sees_a_sign_in_link_that_returns_to_the_form(): void
    {
        $this->get('/product/red-rose-bouquet')
            ->assertOk()
            ->assertSee('Sign in to write a review')
            ->assertSee(route('product.review', 'red-rose-bouquet'), false)
            ->assertDontSee('name="rating"', false);

        // The link is behind `auth`: sign in, then straight back to the form.
        $this->get(route('product.review', 'red-rose-bouquet'))->assertRedirect(route('login'));
        $this->assertSame(route('product.review', 'red-rose-bouquet'), session('url.intended'));

        $this->signIn();
        $this->get(route('product.review', 'red-rose-bouquet'))
            ->assertRedirect(route('product', 'red-rose-bouquet').'#write-review');
    }

    public function test_a_submitted_review_lands_pending_and_is_not_shown(): void
    {
        $user = $this->signIn();

        $this->post(route('product.review.store', 'red-rose-bouquet'), [
            'rating' => 5,
            'body' => 'Arrived fresh and beautifully wrapped.',
        ])->assertRedirect(route('product', 'red-rose-bouquet').'#write-review')
            ->assertSessionHas('review_submitted', 'Thanks! Your review will appear after it is checked.');

        $review = Review::query()->sole();
        $this->assertSame($user->id, $review->user_id);
        $this->assertSame(ReviewStatus::Pending, $review->status);
        $this->assertFalse((bool) $review->is_verified);

        // Not published: the text never reaches the page while pending.
        session()->forget('review_submitted');
        $this->get('/product/red-rose-bouquet')
            ->assertDontSee('Arrived fresh and beautifully wrapped.')
            ->assertSee('You reviewed this product. It is waiting for approval.')
            ->assertDontSee('name="rating"', false);
    }

    public function test_the_thank_you_message_shows_after_submitting(): void
    {
        $this->signIn();

        $this->followingRedirects()
            ->post(route('product.review.store', 'red-rose-bouquet'), ['rating' => 5])
            ->assertOk()
            ->assertSee('Thanks! Your review will appear after it is checked.');
    }

    public function test_a_guest_cannot_submit(): void
    {
        $this->post(route('product.review.store', 'red-rose-bouquet'), ['rating' => 5])
            ->assertRedirect(route('login'));

        $this->assertSame(0, Review::query()->count());
    }

    /**
     * Laravel skips the CSRF check while tests run, so this proves the wiring
     * instead: the route sits in the `web` group (which carries the CSRF
     * middleware), behind `auth` and the review throttle, and the form sends
     * the token.
     */
    public function test_the_write_is_csrf_protected_authenticated_and_throttled(): void
    {
        $middleware = Route::getRoutes()->getByName('product.review.store')?->gatherMiddleware() ?? [];

        $this->assertContains('web', $middleware);
        $this->assertContains('auth', $middleware);
        $this->assertContains('throttle:review', $middleware);
        $this->assertContains(PreventRequestForgery::class, app('router')->getMiddlewareGroups()['web']);

        $this->signIn();
        $this->get('/product/red-rose-bouquet')->assertSee('name="_token"', false);
    }

    public function test_validation_messages_are_the_apis_and_return_to_the_form(): void
    {
        $this->signIn();

        $this->post(route('product.review.store', 'red-rose-bouquet'), ['body' => 'ok'])
            ->assertRedirect(route('product', 'red-rose-bouquet').'#write-review')
            ->assertSessionHasErrors([
                'rating' => 'Please choose a rating.',
                'body' => 'Please write at least a few words.',
            ]);

        $this->post(route('product.review.store', 'red-rose-bouquet'), ['rating' => 9])
            ->assertSessionHasErrors(['rating' => 'A rating is between 1 and 5 stars.']);

        $this->post(route('product.review.store', 'red-rose-bouquet'), ['rating' => 3, 'body' => str_repeat('a', 2001)])
            ->assertSessionHasErrors(['body' => 'Please keep your review under 2,000 characters.']);

        $this->assertSame(0, Review::query()->count());
    }

    public function test_a_failed_rating_is_marked_for_the_scroll_to_first_error(): void
    {
        $this->signIn();

        $this->followingRedirects()
            ->post(route('product.review.store', 'red-rose-bouquet'), [])
            ->assertOk()
            ->assertSee('data-invalid="true"', false)
            ->assertSee('id="rating-error"', false)
            ->assertSee('Please choose a rating.');
    }

    public function test_a_second_review_is_refused_with_a_friendly_message(): void
    {
        $user = $this->signIn();
        app(SubmitReviewAction::class)->handle($this->product, $user, 4, 'First thoughts.');

        $this->post(route('product.review.store', 'red-rose-bouquet'), ['rating' => 2])
            ->assertRedirect(route('product', 'red-rose-bouquet').'#write-review')
            ->assertSessionHas('review_notice', 'You have already reviewed this product.');

        $this->assertSame(1, Review::query()->count());
    }

    public function test_a_review_after_a_delivered_order_is_verified(): void
    {
        $user = $this->signIn();
        $order = Order::factory()->delivered()->create(['user_id' => $user->id]);
        $order->items()->create([
            'product_variant_id' => $this->variant->id,
            'product_name' => $this->product->name,
            'variant_name' => $this->variant->name,
            'sku' => $this->variant->sku,
            'quantity' => 1,
            'unit_price_paise' => $this->variant->price_paise->paise,
            'line_total_paise' => $this->variant->price_paise->paise,
        ]);

        $this->post(route('product.review.store', 'red-rose-bouquet'), ['rating' => 5])->assertRedirect();

        $review = Review::query()->sole();
        $this->assertTrue((bool) $review->is_verified);
        $this->assertSame($order->id, $review->order_id);
    }

    public function test_an_unknown_product_is_a_404(): void
    {
        $this->signIn();

        $this->post(route('product.review.store', 'no-such-flower'), ['rating' => 5])->assertNotFound();
    }

    public function test_the_api_still_accepts_a_review(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/products/red-rose-bouquet/reviews', ['rating' => 5])
            ->assertCreated()
            ->assertJsonPath('data.status', ReviewStatus::Pending->value);
    }
}
