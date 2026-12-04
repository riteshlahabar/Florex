<?php

declare(strict_types=1);

namespace Florex\Catalog\Repositories;

use App\Support\Cache\ModelCache;
use Florex\Catalog\Models\Colour;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Backs the shop's "Flower Colour" filter. The list changes only when an admin
 * edits it, so it is cached under one key and invalidated on save.
 */
class ColourRepository
{
    public const CACHE_KEY = 'catalog.colours.active';

    /**
     * @return Collection<int, Colour>
     */
    public function active(): Collection
    {
        return ModelCache::rememberMany(self::CACHE_KEY, Colour::class, fn (): Collection => Colour::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'name', 'slug', 'hex', 'sort_order']));
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
