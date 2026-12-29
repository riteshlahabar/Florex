<?php

declare(strict_types=1);

namespace Florex\Admin\Actions;

use App\Support\Admin\Reports\ReportPeriod;
use Florex\Admin\Enums\AdminAbility;
use Florex\Admin\Models\AdminUser;
use Florex\Catalog\Actions\CountPendingReviewsAction;
use Florex\Catalog\Actions\CountStockAlertsAction;
use Florex\Content\Actions\CountNewEnquiriesAction;
use Florex\Customers\Actions\CountPendingApprovalsAction;
use Florex\Delivery\Actions\DeliveryOutlookAction;
use Florex\Orders\Actions\CountNewOrdersAction;
use Florex\Orders\Actions\CountOrdersByStatusAction;
use Florex\Orders\Actions\ListNewOrdersAction;
use Florex\Orders\Actions\SummariseSalesAction;
use Florex\Orders\Support\SaleRule;
use Florex\Payments\Actions\CountRefundsAction;

/**
 * The dashboard's numbers, each computed only for an admin allowed to see
 * the screen it comes from - a content editor is not charged a revenue query,
 * and only `sales.view` sees takings.
 *
 * Sales follow SaleRule, as the sales report does: real sales by order date, test
 * orders apart. The counts of work to do include test orders, because the lists
 * they link to do.
 */
final class BuildDashboardAction
{
    public function __construct(
        private readonly CountNewOrdersAction $newOrdersCount,
        private readonly CountPendingReviewsAction $pendingReviews,
        private readonly CountNewEnquiriesAction $newEnquiries,
        private readonly SummariseSalesAction $sales,
        private readonly DeliveryOutlookAction $outlook,
        private readonly ListNewOrdersAction $newOrders,
        private readonly CountOrdersByStatusAction $ordersByStatus,
        private readonly CountPendingApprovalsAction $pendingApprovals,
        private readonly CountStockAlertsAction $stockAlerts,
        private readonly CountRefundsAction $refunds,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(AdminUser $admin): array
    {
        $data = [];

        if ($admin->can(AdminAbility::ViewOrders->value)) {
            $data['newOrdersCount'] = $this->newOrdersCount->handle();
            $data['newOrders'] = $this->newOrders->handle();
            $data['ordersByStatus'] = $this->ordersByStatus->handle();

            // How many is for everyone here; what they took is not.
            $today = $this->sales->handle(ReportPeriod::today());
            $data['salesToday'] = $today['count'];

            if ($admin->can(AdminAbility::ViewSales->value)) {
                $data['today'] = $today;
            }
        }

        if ($admin->can(AdminAbility::ViewSales->value)) {
            $days = ReportPeriod::lastDays();

            $data['last30'] = $this->sales->handle($days);
            $data['averageOrder'] = SaleRule::average($data['last30']['total_paise'], $data['last30']['count']);
            $data['testSales'] = $this->sales->handle($days, SaleRule::TEST);
        }

        if ($admin->can(AdminAbility::ViewPayments->value)) {
            $data['refunds'] = $this->refunds->handle();
        }

        if ($admin->can(AdminAbility::ManageStock->value)) {
            $data['stockAlerts'] = $this->stockAlerts->handle();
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
            $data['pendingApprovals'] = $this->pendingApprovals->handle();
        }

        return $data;
    }
}
