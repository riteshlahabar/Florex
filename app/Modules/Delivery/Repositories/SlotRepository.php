<?php

declare(strict_types=1);

namespace Florex\Delivery\Repositories;

use App\Support\Cache\ModelCache;
use Florex\Delivery\Models\DeliverySlot;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Slot definitions are cached. Slot availability is not - see SlotBookingRepository.
 */
class SlotRepository
{
    public const CACHE_KEY = 'slots.active';

    /**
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
