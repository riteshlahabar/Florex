<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Admin\Enums\AdminRole;
use Florex\Catalog\Enums\ReviewStatus;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\Review;
use Florex\Customers\Models\User;

/**
 * Review moderation.
 *
 * Submission lands everything `pending` and nothing else in FLOREX can publish
 * a review, so before this screen existed a customer's review would never have
 * appeared and the home testimonials section could never have filled.
 *
 * The rating is denormalised onto the product, so the test that matters is that
 * it moves on moderation and only on moderation.
 */
class ReviewModerationTest extends AdminTestCase
{
    public function test_the_queue_shows_pending_reviews_and_hides_decided_ones(): void
    {
        $pending = $this->review(5, 'Beautiful roses, perfectly fresh.');
        $approved = $this->review(4, 'Already published.', ReviewStatus::Approved);

        $this->actingAs($this->admin(), 'admin')
            ->get('/admin/reviews')
            ->assertOk()
            ->assertSee('Beautiful roses, perfectly fresh.')
            ->assertDontSee('Already published.');

        $this->assertSame(ReviewStatus::Approved, $approved->fresh()?->status);
        $this->assertSame(ReviewStatus::Pending, $pending->fresh()?->status);
    }

    public function test_publishing_a_review_makes_it_visible_and_moves_the_product_rating(): void
    {
        $review = $this->review(4);
        $admin = $this->admin();

        // Before: the product shows no rating, because a pending review must
        // not move the public average.
        $this->assertSame(0.0, (float) $review->product->rating_avg);
        $this->assertSame(0, (int) $review->product->rating_count);

        $this->actingAs($admin, 'admin')
            ->post("/admin/reviews/{$review->id}/approve")
            ->assertRedirect();

        $review->refresh();

        $this->assertSame(ReviewStatus::Approved, $review->status);
        $this->assertSame($admin->id, $review->approved_by);
        $this->assertNotNull($review->approved_at);

        $product = $review->product->fresh();
        $this->assertSame(4.0, (float) $product?->rating_avg);
        $this->assertSame(1, (int) $product?->rating_count);
    }

    public function test_the_average_is_computed_from_approved_reviews_only(): void
    {
        $product = Product::factory()->create();

        // Two approved fives and one pending one-star: the average must be 5,
        // not 3.67.
        $this->review(5, product: $product);
        $this->review(5, product: $product);
        $pending = $this->review(1, product: $product);

        $admin = $this->admin();

        foreach (Review::query()->where('rating', 5)->get() as $five) {
            $this->actingAs($admin, 'admin')->post("/admin/reviews/{$five->id}/approve");
        }

        $this->assertSame(5.0, (float) $product->fresh()?->rating_avg);
        $this->assertSame(2, (int) $product->fresh()?->rating_count);
        $this->assertSame(ReviewStatus::Pending, $pending->fresh()?->status);
    }

    public function test_turning_down_a_published_review_removes_it_from_the_average(): void
    {
        $review = $this->review(1);
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')->post("/admin/reviews/{$review->id}/approve");
        $this->assertSame(1.0, (float) $review->product->fresh()?->rating_avg);

        $this->actingAs($admin, 'admin')
            ->post("/admin/reviews/{$review->id}/reject")
            ->assertRedirect();

        $review->refresh();

        $this->assertSame(ReviewStatus::Rejected, $review->status);
        // Taking a review down has to remove its effect, not just hide it.
        $this->assertSame(0.0, (float) $review->product->fresh()?->rating_avg);
        $this->assertSame(0, (int) $review->product->fresh()?->rating_count);
        // And the publication stamps are cleared - it is not published any more.
        $this->assertNull($review->approved_at);
        $this->assertNull($review->approved_by);
    }

    public function test_a_turned_down_review_is_kept_so_the_customer_cannot_retry(): void
    {
        $review = $this->review(1);

        $this->actingAs($this->admin(), 'admin')->post("/admin/reviews/{$review->id}/reject");

        // The unique index on (product_id, user_id) is what enforces one review
        // per customer per product, so deleting a rejected row would hand them
        // an unlimited retry.
        $this->assertDatabaseHas('reviews', [
            'id' => $review->id,
            'status' => ReviewStatus::Rejected->value,
        ]);
    }

    public function test_approving_twice_does_not_double_count_the_review(): void
    {
        $review = $this->review(5);
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')->post("/admin/reviews/{$review->id}/approve")->assertRedirect();
        $this->actingAs($admin, 'admin')->post("/admin/reviews/{$review->id}/approve")->assertRedirect();

        $this->assertSame(1, (int) $review->product->fresh()?->rating_count);
        $this->assertSame(5.0, (float) $review->product->fresh()?->rating_avg);
    }

    public function test_only_a_role_with_review_moderation_can_reach_the_queue(): void
    {
        $review = $this->review(5);

        // Operations handles orders and delivery, not the catalogue.
        $operations = $this->admin(AdminRole::Operations);

        $this->actingAs($operations, 'admin')->get('/admin/reviews')->assertForbidden();
        $this->actingAs($operations, 'admin')
            ->post("/admin/reviews/{$review->id}/approve")
            ->assertForbidden();

        $this->assertSame(ReviewStatus::Pending, $review->fresh()?->status);
    }

    public function test_a_content_editor_cannot_publish_reviews_either(): void
    {
        $review = $this->review(5);

        $this->actingAs($this->admin(AdminRole::ContentEditor), 'admin')
            ->post("/admin/reviews/{$review->id}/approve")
            ->assertForbidden();

        $this->assertSame(ReviewStatus::Pending, $review->fresh()?->status);
    }

    public function test_a_guest_cannot_publish_a_review(): void
    {
        $review = $this->review(5);

        $this->post("/admin/reviews/{$review->id}/approve")->assertRedirect(route('admin.login'));

        $this->assertSame(ReviewStatus::Pending, $review->fresh()?->status);
    }

    private function review(
        int $rating,
        ?string $body = 'A perfectly ordinary review.',
        ReviewStatus $status = ReviewStatus::Pending,
        ?Product $product = null,
    ): Review {
        $review = new Review;

        $review->forceFill([
            'product_id' => ($product ?? Product::factory()->create())->id,
            'user_id' => User::factory()->create()->id,
            'rating' => $rating,
            'body' => $body,
            'is_verified' => true,
            'status' => $status,
        ])->save();

        return $review->refresh();
    }

    public function test_the_reviews_page_has_no_intro_text(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->get('/admin/reviews')
            ->assertOk()
            ->assertDontSee('Nothing a customer writes')
            ->assertDontSee('Reviews are never imported');
    }
}
