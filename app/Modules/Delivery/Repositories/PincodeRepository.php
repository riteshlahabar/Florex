<?php

declare(strict_types=1);

namespace Florex\Delivery\Repositories;

use App\Support\Cache\ModelCache;
use Florex\Delivery\Models\ServicePincode;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class PincodeRepository
{
    public const CACHE_KEY = 'pincodes.active';

    /**
     * Read live, not from cache. This is rule 2's authoritative check, called
     * again inside the order transaction, so it must see a PIN code an admin
     * deactivated a moment ago.
     */
    public function findActive(string $pincode): ?ServicePincode
    {
        return ServicePincode::query()
            ->where('pincode', $pincode)
            ->where('is_active', true)
            ->first();
    }

    /**
     * The serviceable list for the storefront PIN hint, cached.
     *
     * @return Collection<int, ServicePincode>
     */
    public function active(): Collection
    {
        return ModelCache::rememberMany(
            self::CACHE_KEY,
            ServicePincode::class,
            fn (): Collection => ServicePincode::query()
                ->where('is_active', true)
                ->orderBy('pincode')
                ->get()
        );
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
