<?php

declare(strict_types=1);

namespace Florex\Admin\Actions;

use App\Support\Dates;
use Florex\Admin\Enums\AdminAbility;
use Florex\Admin\Models\AdminUser;
use Florex\Catalog\Actions\CountPendingReviewsAction;
use Florex\Content\Actions\CountNewEnquiriesAction;
use Florex\Delivery\Actions\DeliveryOutlookAction;
use Florex\Orders\Actions\CountAwaitingConfirmationAction;
use Florex\Orders\Actions\ListNewOrdersAction;
use Florex\Orders\Actions\SummariseSalesAction;

/**
 * The dashboard's numbers, each computed only for an admin allowed to see
 * the screen it comes from - a content editor is not charged a revenue query,
 * and never sees takings.
 */
final class BuildDashboardAction
{
    public function __construct(
        private readonly CountAwaitingConfirmationAction $awaitingConfirmation,
        private readonly CountPendingReviewsAction $pendingReviews,
        private readonly CountNewEnquiriesAction $newEnquiries,
        private readonly SummariseSalesAction $sales,
        private readonly DeliveryOutlookAction $outlook,
        private readonly ListNewOrdersAction $newOrders,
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

            $data['awaitingConfirmation'] = $this->awaitingConfirmation->handle();
            $data['newOrders'] = $this->newOrders->handle();
            $data['today'] = $this->sales->handle($today->utc(), $now);
            $data['last30'] = $this->sales->handle($today->subDays(29)->utc(), $now);
        }

        if ($admin->can(AdminAbility::ManageDelivery->value)) {
            $data['outlook'] = $this->outlook->handle(3);
            $data['nearPercent'] = (int) setting('delivery.near_full_percent', '80');
        }

        if ($admin->can(AdminAbility::ModerateReviews->value)) {
            $data['pendingReviews'] = $this->pendingReviews->handle();
        }

        if ($admin->can(AdminAbility::ViewCustomers->value)) {
            $data['newEnquiries'] = $this->newEnquiries->handle();
        }

        return $data;
    }
}
