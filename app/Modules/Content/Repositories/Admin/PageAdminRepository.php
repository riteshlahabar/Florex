<?php

declare(strict_types=1);

namespace Florex\Content\Repositories\Admin;

use App\Support\Admin\SimpleTableSource;
use Florex\Content\Models\Page;
use Illuminate\Database\Eloquent\Builder;

/**
 * @extends SimpleTableSource<Page>
 */
class PageAdminRepository extends SimpleTableSource
{
    public function findBySlug(string $slug): ?Page
    {
        return Page::query()->where('slug', $slug)->first();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function save(?Page $page, array $attributes): Page
    {
        $page ??= new Page;
        $page->fill($attributes)->save();

        return $page->refresh();
    }

    protected function model(): string
    {
        return Page::class;
    }

    protected function searchColumns(): array
    {
        return ['title', 'slug'];
    }

    protected function statusColumn(): ?string
    {
        return 'is_published';
    }

    protected function defaultOrder(Builder $builder): void
    {
        $builder->orderBy('title');
    }
}
