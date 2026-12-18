<?php

declare(strict_types=1);

namespace Florex\Orders\Repositories\Admin;

use App\Support\Admin\TableQuery;
use Illuminate\Database\Eloquent\Builder;

/**
 * The orders waiting for an admin's decision - the oldest first, because an
 * unattended queue means customers waiting.
 */
class ConfirmationQueueRepository extends OrderAdminRepository
{
    protected function defaultOrder(Builder $builder): void
    {
        $builder->orderBy('placed_at')->orderBy('id');
    }

    protected function applyFilters(Builder $builder, TableQuery $query): void
    {
        $builder->with(['items', 'slot', 'user'])->awaitingAdminDecision();
    }
}
