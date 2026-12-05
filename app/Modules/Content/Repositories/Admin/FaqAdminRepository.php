<?php

declare(strict_types=1);

namespace Florex\Content\Repositories\Admin;

use App\Support\Admin\SimpleTableSource;
use App\Support\Admin\TableQuery;
use Florex\Content\Models\Faq;
use Illuminate\Database\Eloquent\Builder;

/**
 * @extends SimpleTableSource<Faq>
 */
class FaqAdminRepository extends SimpleTableSource
{
    public function findByQuestion(string $question): ?Faq
    {
        return Faq::query()->where('question', $question)->first();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function save(?Faq $faq, array $attributes): Faq
    {
        $faq ??= new Faq;
        $faq->fill($attributes)->save();

        return $faq->refresh();
    }

    /**
     * @return array<string, string>
     */
    public function categories(): array
    {
        return Faq::query()->distinct()->orderBy('category')->pluck('category', 'category')->all();
    }

    protected function model(): string
    {
        return Faq::class;
    }

    protected function searchColumns(): array
    {
        return ['question', 'answer', 'category'];
    }

    protected function applyFilters(Builder $builder, TableQuery $query): void
    {
        if ($query->filter('category') !== null) {
            $builder->where('category', (string) $query->filter('category'));
        }
    }

    protected function defaultOrder(Builder $builder): void
    {
        $builder->orderBy('category')->orderBy('sort_order')->orderBy('id');
    }
}
