<?php

declare(strict_types=1);

namespace Florex\Content\Repositories;

use App\Support\Cache\ModelCache;
use Florex\Content\Models\Faq;
use Florex\Payments\Support\PaymentWording;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * The FAQ page, grouped by the admin-entered category so the accordion renders
 * one block per topic. Cached under one key, invalidated on save.
 */
class FaqRepository
{
    public const CACHE_KEY = 'content.faqs.grouped';

    public function __construct(private readonly PaymentWording $paymentWording) {}

    /**
     * Active FAQs keyed by category, each group in its own sort order.
     *
     * The grouping is applied after the cache read, because a cached payload is
     * a flat list of rows - see ModelCache. So is the payment wording, which
     * follows settings the FAQ cache knows nothing about.
     *
     * @return Collection<string, Collection<int, Faq>>
     */
    public function groupedActive(): Collection
    {
        return ModelCache::rememberMany(self::CACHE_KEY, Faq::class, fn (): EloquentCollection => Faq::query()
            ->where('is_active', true)
            ->orderBy('category')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get())
            ->each(function (Faq $faq): void {
                $faq->answer = (string) $this->paymentWording->resolve($faq->answer);
            })
            ->groupBy(fn (Faq $faq): string => (string) $faq->category);
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
