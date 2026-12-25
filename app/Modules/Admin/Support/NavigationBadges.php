<?php

declare(strict_types=1);

namespace Florex\Admin\Support;

use Florex\Catalog\Actions\CountOpenReportsAction;
use Florex\Catalog\Actions\CountPendingQuestionsAction;
use Florex\Catalog\Actions\CountPendingReviewsAction;
use Florex\Content\Actions\CountNewEnquiriesAction;
use Florex\Orders\Actions\CountNewOrdersAction;

/**
 * The numbers on the sidebar.
 *
 * Keyed by string rather than by closure because `config/admin-nav.php` names
 * them and `config:cache` cannot serialise a closure - a config array holding
 * one makes `php artisan config:cache` fail at deploy time, which is a
 * miserable way to find out.
 *
 * Counted once per request, lazily: the sidebar renders on every admin screen,
 * so a count issued per item would be three queries on every page view, and a
 * count issued eagerly would charge the Content editor for a query against
 * orders they cannot see.
 */
class NavigationBadges
{
    /**
     * @var array<string, int>
     */
    private array $counted = [];

    public function __construct(
        private readonly CountNewOrdersAction $newOrders,
        private readonly CountPendingReviewsAction $pendingReviews,
        private readonly CountPendingQuestionsAction $pendingQuestions,
        private readonly CountOpenReportsAction $openReports,
        private readonly CountNewEnquiriesAction $newEnquiries,
    ) {}

    public function count(string $key): ?int
    {
        if (array_key_exists($key, $this->counted)) {
            return $this->counted[$key];
        }

        $count = match ($key) {
            // Rule 5's new orders. The one number in the panel someone must act on.
            'orders.new' => $this->newOrders->handle(),
            'reviews.pending' => $this->pendingReviews->handle(),
            'questions.pending' => $this->pendingQuestions->handle(),
            'reported.open' => $this->openReports->handle(),
            'enquiries.new' => $this->newEnquiries->handle(),
            default => null,
        };

        if ($count === null) {
            return null;
        }

        return $this->counted[$key] = $count;
    }
}
