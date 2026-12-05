<?php

declare(strict_types=1);

namespace Florex\Delivery\Repositories\Admin;

use App\Support\Admin\SimpleTableSource;
use Florex\Delivery\Models\DeliverySlot;
use Illuminate\Database\Eloquent\Builder;

/**
 * Every delivery slot, closed ones included so they can be reopened.
 *
 * @extends SimpleTableSource<DeliverySlot>
 */
class SlotAdminRepository extends SimpleTableSource
{
    protected function model(): string
    {
        return DeliverySlot::class;
    }

    protected function searchColumns(): array
    {
        return ['label'];
    }

    protected function defaultOrder(Builder $builder): void
    {
        $builder->orderByDesc('is_active')->orderBy('sort_order')->orderBy('start_time');
    }

    public function findByLabel(string $label): ?DeliverySlot
    {
        return DeliverySlot::query()->where('label', $label)->first();
    }
}
