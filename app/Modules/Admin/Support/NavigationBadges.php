<?php

declare(strict_types=1);

namespace Florex\Admin\Support;

use Florex\Catalog\Repositories\ReviewRepository;
use Florex\Content\Enums\ContactSubmissionStatus;
use Florex\Content\Repositories\ContactSubmissionRepository;
use Florex\Orders\Repositories\OrderRepository;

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
        private readonly OrderRepository $orders,
        private readonly ReviewRepository $reviews,
        private readonly ContactSubmissionRepository $enquiries,
    ) {}

    public function count(string $key): ?int
    {
        if (array_key_exists($key, $this->counted)) {
            return $this->counted[$key];
        }

        $count = match ($key) {
            // Rule 5's queue. The one number in the panel someone must act on.
            'orders.awaiting_confirmation' => $this->orders->awaitingConfirmationCount(),
            'reviews.pending' => $this->reviews->pendingCount(),
            'enquiries.new' => $this->enquiries->countByStatus(ContactSubmissionStatus::New),
            default => null,
        };

        if ($count === null) {
            return null;
        }

        return $this->counted[$key] = $count;
    }
}
