<?php

declare(strict_types=1);

namespace Florex\Content\Repositories;

use App\Support\Cache\ModelCache;
use Florex\Content\Models\Page;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * CMS pages behind the /{slug} catch-all - about, contact, delivery, policies.
 * Each page is cached under its own key so publishing one does not invalidate
 * the others.
 */
class PageRepository
{
    public const CACHE_PREFIX = 'content.page.';

    /**
     * Published pages only. Null for a miss, so the caller raises the 404.
     */
    public function findBySlug(string $slug): ?Page
    {
        return ModelCache::rememberOne(
            self::CACHE_PREFIX.$slug,
            Page::class,
            fn (): ?Page => Page::query()
                ->where('is_published', true)
                ->where('slug', $slug)
                ->first()
        );
    }

    /**
     * Slug and last change of every published page, for the sitemap.
     *
     * @return Collection<int, Page>
     */
    public function published(): Collection
    {
        return Page::query()
            ->where('is_published', true)
            ->orderBy('id')
            ->get(['id', 'slug', 'updated_at']);
    }

    public function forget(string $slug): void
    {
        Cache::forget(self::CACHE_PREFIX.$slug);
    }
}
