<?php

declare(strict_types=1);

namespace Florex\Content\Repositories\Admin;

use Florex\Content\Models\Faq;
use Illuminate\Database\Eloquent\Collection;

/**
 * Writes to the FAQs, edited as one ordered list on the homepage FAQ section
 * form. The `faqs` table stays the one source the FAQ page, the API and the
 * homepage FAQ block all read.
 */
class FaqAdminRepository
{
    /**
     * @return Collection<int, Faq>
     */
    public function allOrdered(): Collection
    {
        return Faq::query()->orderBy('sort_order')->orderBy('id')->get();
    }

    /**
     * @return array<int, string> the groups already in use, for suggestions
     */
    public function categories(): array
    {
        return Faq::query()->distinct()->orderBy('category')->pluck('category')->filter()->values()->all();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function save(?Faq $faq, array $attributes): Faq
    {
        $faq ??= new Faq;
        $faq->fill($attributes)->save();

        return $faq;
    }

    /**
     * @param  array<int, int>  $keepIds
     */
    public function deleteExcept(array $keepIds): void
    {
        Faq::query()->whereNotIn('id', $keepIds === [] ? [0] : $keepIds)->delete();
    }
}
