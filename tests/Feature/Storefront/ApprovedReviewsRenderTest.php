<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Admin\Models\AdminUser;
use Florex\Catalog\Actions\ApproveReviewAction;
use Florex\Catalog\Actions\SubmitReviewAction;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\Review;
use Florex\Content\Enums\HomeSectionType;
use Florex\Content\Models\HomeSection;
use Florex\Customers\Models\User;

/**
 * The review branches of the product page and the homepage.
 *
 * These were unreachable until review moderation existed: submission has
 * always landed `pending`, and nothing could publish one, so `rating_avg` and
 * `rating_count` never moved and every "there are approved reviews" branch was
 * dead code that had never rendered. Phase 4's moderation screens changed
 * that, which makes this the first point at which the branches can be proved.
 *
 * Phase 3's own handover note said "testimonials correctly do not render -
 * there are no approved reviews on a fresh install", which is true and was the
 * whole of the evidence. That is a statement about the empty branch only. The
 * filled branch divides by a count, reads a nullable `approved_at` and
 * paginates, none of which the empty branch exercises.
 *
 * Reviews are published through `ApproveReviewAction` rather than written as
 * approved rows directly: `status`, `approved_at`, `approved_by` and
 * `is_verified` are deliberately not mass assignable, and a test that forced
 * them would be rendering a row the application cannot actually produce.
 */
class ApprovedReviewsRenderTest extends StorefrontTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seedStorefront();
    }

    public function test_the_product_page_shows_an_approved_review_and_its_rating_breakdown(): void
    {
        $product = $this->seededProduct();

        $this->approvedReview($product, 4, 'The lilies arrived exactly on the morning we asked for.');

        $this->get('/product/'.$product->slug)
            ->assertOk()
            ->assertSee('Customer reviews')
            ->assertSee('The lilies arrived exactly on the morning we asked for.')
            ->assertDontSee('This flower has no reviews yet.')
            // The breakdown bar is a percentage of the approved count, so a
            // single 4-star review is the whole of the 4-star row.
            ->assertSee('width: 100%', false);
    }

    /**
     * With nothing approved, the section is the empty state - which is what a
     * fresh install shows.
     */
    public function test_an_unmoderated_product_shows_the_empty_state(): void
    {
        $product = $this->seededProduct();

        app(SubmitReviewAction::class)->handle(
            $product,
            User::factory()->create(['name' => 'Rohit Deshmukh']),
            5,
            'Not yet moderated and must not be public.'
        );

        $this->get('/product/'.$product->slug)
            ->assertOk()
            ->assertSee('This flower has no reviews yet.')
            ->assertDontSee('Not yet moderated and must not be public.');
    }

    /**
     * A pending review must not appear **in the list**, and that needs the
     * list to be rendering at all.
     *
     * The first version of this test had only a pending review, so the
     * section fell to its empty state and `$detail->reviews` was never
     * reached: removing the `status` filter from
     * `ReviewRepository::approvedFor()` left the test green. The gate is
     * `approvedReviewCount()`, which is counted separately - so proving the
     * list filters requires an approved review to open the gate and a pending
     * one that must still not show through it.
     */
    public function test_a_pending_review_does_not_leak_into_a_list_that_is_rendering(): void
    {
        $product = $this->seededProduct();

        $this->approvedReview($product, 4, 'Approved and visible.');

        app(SubmitReviewAction::class)->handle(
            $product,
            User::factory()->create(['name' => 'Rohit Deshmukh']),
            1,
            'Pending and must never be public.'
        );

        $this->get('/product/'.$product->slug)
            ->assertOk()
            ->assertDontSee('This flower has no reviews yet.')
            ->assertSee('Approved and visible.')
            ->assertDontSee('Pending and must never be public.');
    }

    /**
     * The denormalised rating on the product moves on approval and nowhere
     * else, so the page's star summary and its review list are two renderings
     * of the same approved set.
     */
    public function test_the_star_summary_reflects_the_approved_reviews(): void
    {
        $product = $this->seededProduct();

        $this->approvedReview($product, 5, 'Beautiful roses.');
        $this->approvedReview($product, 3, 'Lovely, but a day late.');

        $this->get('/product/'.$product->slug)->assertOk();

        $product->refresh();

        $this->assertSame(2, (int) $product->rating_count);
        $this->assertSame(4.0, (float) $product->rating_avg);
    }

    /**
     * The home testimonials section renders nothing on a fresh install - there
     * is nothing approved - and fills once there is. Both halves matter: the
     * empty branch is what a new install shows, and the filled branch is the
     * one that had never run.
     */
    public function test_the_home_testimonials_section_fills_once_a_review_is_approved(): void
    {
        $section = HomeSection::query()
            ->where('type', HomeSectionType::Testimonials)
            ->firstOrFail();

        $this->get('/')
            ->assertOk()
            ->assertDontSee('id="testimonials"', false);

        $this->approvedReview(
            $this->seededProduct(),
            5,
            'FLOREX got the garlands to the hall before the guests did.',
            'Asha Kulkarni',
        );

        $this->get('/')
            ->assertOk()
            ->assertSee('id="testimonials"', false)
            ->assertSee($section->title)
            ->assertSee('FLOREX got the garlands to the hall before the guests did.')
            // The initials avatar is derived from the reviewer's name, so a
            // null name must not reach it as "AK" for everyone.
            ->assertSee('>AK</span>', false);
    }

    /**
     * Publish a review the way the application does: submit it, then moderate
     * it. Returns the approved row.
     *
     * The moderator is an `AdminUser`, which is what `reviews.approved_by`
     * now references - a review is published by a member of staff, never by a
     * customer. Under the original `constrained('users')` key this either
     * rejected every moderation outright or silently recorded whichever
     * customer happened to share that id.
     */
    private function approvedReview(
        Product $product,
        int $rating,
        string $body,
        ?string $reviewerName = null,
    ): Review {
        $review = app(SubmitReviewAction::class)->handle(
            $product,
            User::factory()->create(['name' => $reviewerName ?? 'Meera Joshi']),
            $rating,
            $body,
        );

        $moderator = AdminUser::query()->create([
            'name' => 'Moderator',
            'email' => 'moderator-'.$product->id.'-'.$rating.'@florex.example',
            'password' => bcrypt('not-used-here'),
            'role' => 'manager',
        ]);

        return app(ApproveReviewAction::class)->handle($review, $moderator->id);
    }

    private function seededProduct(): Product
    {
        return Product::query()->where('is_active', true)->firstOrFail();
    }
}
