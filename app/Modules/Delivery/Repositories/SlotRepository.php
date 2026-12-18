<?php

declare(strict_types=1);

namespace Florex\Delivery\Repositories;

use App\Support\Cache\ModelCache;
use Carbon\CarbonInterface;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Delivery\Support\SlotDateRange;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Slot definitions are cached. Slot availability is not - see SlotBookingRepository.
 */
class SlotRepository
{
    public const CACHE_KEY = 'slots.active';

    /**
     * Every active slot, whatever its date range.
     *
     * @return Collection<int, DeliverySlot>
     */
    public function active(): Collection
    {
        return ModelCache::rememberMany(
            self::CACHE_KEY,
            DeliverySlot::class,
            fn (): Collection => DeliverySlot::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('start_time')
                ->get()
        );
    }

    /**
     * The active slots that run on a date - its date range covers it, or it
     * has none. The one list every customer-facing date and slot answer uses.
     *
     * @return Collection<int, DeliverySlot>
     */
    public function activeOn(CarbonInterface $date): Collection
    {
        return $this->active()
            ->filter(fn (DeliverySlot $slot): bool => SlotDateRange::covers($slot, $date))
            ->values();
    }

    /**
     * Read live, not from cache: this is the slot the order transaction is
     * about to reserve against, so it must reflect a slot an admin has just
     * deactivated.
     */
    public function findActive(int $slotId): ?DeliverySlot
    {
        return DeliverySlot::query()
            ->whereKey($slotId)
            ->where('is_active', true)
            ->first();
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
