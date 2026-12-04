<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use Florex\Catalog\Enums\ReviewStatus;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\Review;

/**
 * POST /products/{slug}/reviews
 *
 * The two things this endpoint must never do: publish text straight onto a
 * public product page, and let a customer award themselves the verified-buyer
 * badge. Both are decided in the Action; these tests prove the API cannot talk
 * it out of either.
 */
class ReviewSubmissionTest extends ApiTestCase
{
    public function test_a_submitted_review_lands_pending_and_is_not_published(): void
    {
        [$user, $token] = $this->customerWithToken();
        Product::factory()->create(['slug' => 'red-rose-bouquet']);

        $this->asCustomer($token, 'POST', 'products/red-rose-bouquet/reviews', [
            'rating' => 5,
            'body' => 'Arrived beautifully wrapped and perfectly fresh.',
        ])
            ->assertCreated()
            ->assertJsonPath('data.status', ReviewStatus::Pending->value);

        $this->assertDatabaseHas('reviews', [
            'user_id' => $user->id,
            'rating' => 5,
            'status' => ReviewStatus::Pending->value,
        ]);

        // And it does not appear on the public listing.
        $this->getJson($this->url('products/red-rose-bouquet/reviews'))
            ->assertOk()
            ->assertJsonPath('meta.total', 0);
    }

    public function test_a_customer_cannot_award_themselves_the_verified_badge(): void
    {
        [, $token] = $this->customerWithToken();
        Product::factory()->create(['slug' => 'red-rose-bouquet']);

        // The client sends is_verified. It must be ignored - verification comes
        // from a delivered order, not from the request.
        $this->asCustomer($token, 'POST', 'products/red-rose-bouquet/reviews', [
            'rating' => 5,
            'body' => 'Lovely flowers, thank you.',
            'is_verified' => true,
            'status' => ReviewStatus::Approved->value,
        ])
            ->assertCreated()
            ->assertJsonPath('data.is_verified', false);

        $review = Review::query()->firstOrFail();

        $this->assertFalse((bool) $review->is_verified);
        $this->assertSame(ReviewStatus::Pending, $review->status);
    }

    public function test_the_public_rating_average_does_not_move_on_a_pending_review(): void
    {
        [, $token] = $this->customerWithToken();
        $product = Product::factory()->create(['slug' => 'red-rose-bouquet']);

        $this->asCustomer($token, 'POST', 'products/red-rose-bouquet/reviews', [
            'rating' => 1,
            'body' => 'Not what I expected at all.',
        ])->assertCreated();

        // A one-star review awaiting moderation must not drag the shown average.
        $this->assertSame(0.0, (float) $product->fresh()?->rating_avg);
        $this->assertSame(0, (int) $product->fresh()?->rating_count);
    }

    public function test_one_review_per_customer_per_product(): void
    {
        [, $token] = $this->customerWithToken();
        Product::factory()->create(['slug' => 'red-rose-bouquet']);

        $payload = ['rating' => 4, 'body' => 'Very nice indeed.'];

        $this->asCustomer($token, 'POST', 'products/red-rose-bouquet/reviews', $payload)->assertCreated();

        $this->asCustomer($token, 'POST', 'products/red-rose-bouquet/reviews', $payload)
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'REVIEW_ALREADY_SUBMITTED');

        $this->assertSame(1, Review::query()->count());
    }

    public function test_a_rating_outside_one_to_five_is_a_field_error(): void
    {
        [, $token] = $this->customerWithToken();
        Product::factory()->create(['slug' => 'red-rose-bouquet']);

        $this->asCustomer($token, 'POST', 'products/red-rose-bouquet/reviews', ['rating' => 9])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_FAILED')
            ->assertJsonPath('error.errors.rating.0', 'A rating is between 1 and 5 stars.');

        $this->assertSame(0, Review::query()->count());
    }

    public function test_submitting_a_review_requires_authentication(): void
    {
        Product::factory()->create(['slug' => 'red-rose-bouquet']);

        $this->postJson($this->url('products/red-rose-bouquet/reviews'), ['rating' => 5])
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }

    public function test_reviewing_an_unknown_product_is_a_404(): void
    {
        [, $token] = $this->customerWithToken();

        $this->asCustomer($token, 'POST', 'products/not-a-real-product/reviews', ['rating' => 5])
            ->assertStatus(404)
            ->assertJsonPath('error.code', 'NOT_FOUND');
    }
}
