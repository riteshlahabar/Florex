<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Admin\Models\AdminUser;
use Florex\Catalog\Actions\ApproveReviewAction;
use Florex\Catalog\Actions\RejectReviewAction;
use Florex\Catalog\Models\Review;
use Florex\Catalog\Repositories\ReviewRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Review moderation.
 *
 * Every review arrives `pending` and nothing else in FLOREX can publish one, so
 * without this screen a customer's review would sit invisible forever - and the
 * home page's testimonials section, which draws on approved reviews, would stay
 * permanently empty.
 *
 * Oldest first: the customer who reviewed a week ago has waited longest.
 */
final class ReviewModerationController extends Controller
{
    public function index(ReviewRepository $reviews): View
    {
        return view('admin.reviews.moderation-queue', [
            'reviews' => $reviews->paginatePending(),
        ]);
    }

    public function approve(Request $request, Review $review, ApproveReviewAction $approve): RedirectResponse
    {
        $approve->handle($review, $this->adminId($request->user('admin')));

        return back()->with('status', 'Review published.');
    }

    public function reject(Request $request, Review $review, RejectReviewAction $reject): RedirectResponse
    {
        $reject->handle($review, $this->adminId($request->user('admin')));

        return back()->with('status', 'Review turned down. It stays on file, so the customer cannot re-submit.');
    }

    private function adminId(?AdminUser $admin): int
    {
        return (int) $admin?->getAuthIdentifier();
    }
}
