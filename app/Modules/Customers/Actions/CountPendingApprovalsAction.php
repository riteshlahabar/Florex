<?php

declare(strict_types=1);

namespace Florex\Customers\Actions;

use App\Support\Admin\TableQuery;
use Florex\Customers\Enums\ApprovalStatus;
use Florex\Customers\Repositories\Admin\CustomerAdminRepository;

/**
 * How many customers wait for FLOREX to approve them. Counted with the customers
 * list's own filter, so the dashboard and the list it links to agree.
 */
class CountPendingApprovalsAction
{
    /** The filters of the customers list that show them. */
    public const array FILTERS = ['approval' => ApprovalStatus::Pending->value];

    public function __construct(private readonly CustomerAdminRepository $customers) {}

    public function handle(): int
    {
        return $this->customers->countForTable(new TableQuery(filters: self::FILTERS));
    }
}
