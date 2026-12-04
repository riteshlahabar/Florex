<?php

declare(strict_types=1);

namespace Florex\Content\Repositories;

use App\Support\Cache\ModelCache;
use Florex\Content\Models\HomeSection;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * The composition of the home page: a fixed set of section types the admin can
 * reorder, retitle and toggle. Cached under one key, invalidated on save.
 */
class HomeSectionRepository
{
    public const CACHE_KEY = 'content.home_sections.active';

    /**
     * @return Collection<int, HomeSection>
     */
    public function activeOrdered(): Collection
    {
        return ModelCache::rememberMany(
            self::CACHE_KEY,
            HomeSection::class,
            fn (): Collection => HomeSection::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
        );
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
