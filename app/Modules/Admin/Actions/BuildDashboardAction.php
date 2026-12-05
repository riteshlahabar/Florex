<?php

declare(strict_types=1);

namespace Florex\Admin\Actions;

use App\Support\Dates;
use Florex\Admin\Enums\AdminAbility;
use Florex\Admin\Models\AdminUser;
use Florex\Catalog\Repositories\ReviewRepository;
use Florex\Content\Enums\ContactSubmissionStatus;
use Florex\Content\Repositories\ContactSubmissionRepository;
use Florex\Delivery\Actions\DeliveryOutlookAction;
use Florex\Orders\Repositories\OrderRepository;

/**
 * The dashboard's numbers, each computed only for an admin allowed to see
 * the screen it comes from - a content editor is not charged a revenue query,
 * and never sees takings.
 */
final class BuildDashboardAction
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly ReviewRepository $reviews,
        private readonly ContactSubmissionRepository $enquiries,
        private readonly DeliveryOutlookAction $outlook,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(AdminUser $admin): array
    {
        $data = [];

        if ($admin->can(AdminAbility::ViewOrders->value)) {
            $today = Dates::today();
            $now = now();

            $data['awaitingConfirmation'] = $this->orders->awaitingConfirmationCount();
            $data['today'] = $this->orders->salesBetween($today->utc(), $now);
            $data['last30'] = $this->orders->salesBetween($today->subDays(29)->utc(), $now);
        }

        if ($admin->can(AdminAbility::ManageDelivery->value)) {
            $data['outlook'] = $this->outlook->handle(3);
            $data['nearPercent'] = (int) setting('delivery.near_full_percent', '80');
        }

        if ($admin->can(AdminAbility::ModerateReviews->value)) {
            $data['pendingReviews'] = $this->reviews->pendingCount();
        }

        if ($admin->can(AdminAbility::ViewCustomers->value)) {
            $data['newEnquiries'] = $this->enquiries->countByStatus(ContactSubmissionStatus::New);
        }

        return $data;
    }
}
