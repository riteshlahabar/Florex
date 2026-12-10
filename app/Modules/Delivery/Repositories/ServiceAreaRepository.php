<?php

declare(strict_types=1);

namespace Florex\Delivery\Repositories;

use Florex\Delivery\Enums\ServiceAreaType;
use Florex\Delivery\Models\ServiceArea;

/**
 * Read live, not cached: like the PIN list, this is rule 2's authoritative
 * check and runs again inside the order transaction, so an area switched off a
 * moment ago must already be refused.
 */
class ServiceAreaRepository
{
    /**
     * The most specific active area covering a place: its city, else its
     * state, else all of India. Null when none covers it.
     */
    public function bestMatchFor(string $district, string $state): ?ServiceArea
    {
        $candidates = ServiceArea::query()
            ->where('is_active', true)
            ->where(function ($query) use ($district, $state): void {
                $query->where(fn ($q) => $q->where('type', ServiceAreaType::City->value)
                    ->where('state', $state)->where('district', $district))
                    ->orWhere(fn ($q) => $q->where('type', ServiceAreaType::State->value)->where('state', $state))
                    ->orWhere('type', ServiceAreaType::Country->value);
            })
            ->get();

        foreach ([ServiceAreaType::City, ServiceAreaType::State, ServiceAreaType::Country] as $type) {
            $match = $candidates->first(fn (ServiceArea $area): bool => $area->type === $type);

            if ($match !== null) {
                return $match;
            }
        }

        return null;
    }
}
