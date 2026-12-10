<?php

declare(strict_types=1);

namespace Florex\Delivery\Repositories;

use Florex\Delivery\Models\IndiaPincode;
use Illuminate\Support\Facades\Cache;

/**
 * Where an Indian PIN code is. Reference data that changes only when the India
 * Post file is reloaded, so the pick-lists are cached.
 */
class IndiaPincodeRepository
{
    private const STATES_KEY = 'india_pincodes.states';

    private const DISTRICTS_KEY = 'india_pincodes.districts';

    public function find(string $pincode): ?IndiaPincode
    {
        return IndiaPincode::query()->find($pincode);
    }

    /**
     * @return array<int, string>
     */
    public function states(): array
    {
        return Cache::rememberForever(self::STATES_KEY, fn (): array => IndiaPincode::query()
            ->distinct()->orderBy('state')->pluck('state')->all());
    }

    /**
     * Every district, grouped by state, for the city picker.
     *
     * @return array<string, array<int, string>>
     */
    public function districtsByState(): array
    {
        return Cache::rememberForever(self::DISTRICTS_KEY, function (): array {
            $grouped = [];

            IndiaPincode::query()->select(['state', 'district'])->distinct()
                ->orderBy('state')->orderBy('district')->get()
                ->each(function (IndiaPincode $row) use (&$grouped): void {
                    $grouped[$row->state][] = $row->district;
                });

            return $grouped;
        });
    }

    public function hasDistrict(string $state, string $district): bool
    {
        return IndiaPincode::query()->where('state', $state)->where('district', $district)->exists();
    }

    public function hasState(string $state): bool
    {
        return IndiaPincode::query()->where('state', $state)->exists();
    }
}
