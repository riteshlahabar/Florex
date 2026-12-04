<?php

declare(strict_types=1);

namespace Florex\Offers\Repositories;

use Florex\Offers\Models\Offer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * The storefront Offers page. Offers carry a live window like banners do, so
 * these reads are deliberately NOT cached - an offer scheduled to start at noon
 * has to appear at noon.
 */
class OfferRepository
{
    /**
     * Active offers whose schedule covers now, in the admin's order. A null
     * bound means "no bound", so an unscheduled offer is always live.
     *
     * @return Collection<int, Offer>
     */
    public function live(): Collection
    {
        return $this->liveQuery()->orderBy('sort_order')->orderBy('id')->get();
    }

    /**
     * One live offer by slug. Null for a miss or an expired one, so the caller
     * raises the 404.
     */
    public function findLiveBySlug(string $slug): ?Offer
    {
        return $this->liveQuery()->where('slug', $slug)->first();
    }

    /**
     * @return Builder<Offer>
     */
    private function liveQuery(): Builder
    {
        $now = Carbon::now();

        return Offer::query()
            ->where('is_active', true)
            ->where(fn (Builder $query) => $query
                ->whereNull('starts_at')
                ->orWhere('starts_at', '<=', $now))
            ->where(fn (Builder $query) => $query
                ->whereNull('ends_at')
                ->orWhere('ends_at', '>=', $now));
    }
}
