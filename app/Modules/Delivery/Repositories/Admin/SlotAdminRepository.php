<?php

declare(strict_types=1);

namespace Florex\Delivery\Repositories\Admin;

use App\Support\Admin\SimpleTableSource;
use Florex\Delivery\Models\DeliverySlot;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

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

    /**
     * The import's natural key: the same times on the same date range. Two
     * slots may share times on different ranges (e.g. a festival week).
     */
    public function findMatching(string $startTime, string $endTime, ?string $availableFrom, ?string $availableUntil): ?DeliverySlot
    {
        return DeliverySlot::query()
            ->whereTime('start_time', $startTime)
            ->whereTime('end_time', $endTime)
            ->when($availableFrom === null, fn (Builder $q) => $q->whereNull('available_from'), fn (Builder $q) => $q->whereDate('available_from', $availableFrom))
            ->when($availableUntil === null, fn (Builder $q) => $q->whereNull('available_until'), fn (Builder $q) => $q->whereDate('available_until', $availableUntil))
            ->first();
    }

    public function isInUse(DeliverySlot $slot): bool
    {
        return DB::table('orders')->where('delivery_slot_id', $slot->id)->exists()
            // An order rescheduled away still names it in its earlier attempt.
            || DB::table('delivery_attempts')->where('delivery_slot_id', $slot->id)->exists();
    }

    public function delete(DeliverySlot $slot): void
    {
        $slot->delete();
    }
}
