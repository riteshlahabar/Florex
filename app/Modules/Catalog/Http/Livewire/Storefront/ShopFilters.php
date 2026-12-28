<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Livewire\Storefront;

use Florex\Catalog\Data\ProductFilters;
use Florex\Catalog\Enums\ProductSort;
use Florex\Customers\Support\PriceAccess;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The shop filter sidebar, applied as the customer ticks.
 *
 * It does not render results itself: each change navigates to the same page
 * with the filters in the query string. So every filtered view is still a
 * real, shareable URL, the listing stays one query in ShopController, and the
 * result count, sort and pagination can never disagree with the filters.
 * Without JS the same markup is a plain GET form with an Apply button.
 *
 * The price range is for customers who may see prices only. For anyone else it
 * is not shown, not kept in the address, and ListProductsAction ignores it.
 */
class ShopFilters extends Component
{
    /**
     * Plain arrays, not models: a model collection would be re-queried on every
     * round trip and lose the `products_count` the listing action computed.
     *
     * @var array<int, array{id: int, name: string, count: int}>
     */
    #[Locked]
    public array $categoryOptions = [];

    /** @var array<int, array{id: int, name: string, hex: string|null}> */
    #[Locked]
    public array $colourOptions = [];

    #[Locked]
    public string $action = '';

    /** @var array<string, string> the query values carried through untouched */
    #[Locked]
    public array $carry = [];

    public ?int $categoryId = null;

    /** @var array<int, int> */
    public array $colourIds = [];

    public bool $availableOnly = false;

    /** Rupees as typed, whole or with paise. */
    public string $minPrice = '';

    public string $maxPrice = '';

    /**
     * @param  Collection<int, mixed>  $categories
     * @param  Collection<int, mixed>  $colours
     */
    public function mount(Collection $categories, Collection $colours): void
    {
        $this->categoryOptions = $categories->map(fn ($category): array => [
            'id' => (int) $category->id, 'name' => (string) $category->name, 'count' => (int) $category->products_count,
        ])->values()->all();
        $this->colourOptions = $colours->map(fn ($colour): array => [
            'id' => (int) $colour->id, 'name' => (string) $colour->name, 'hex' => $colour->hex,
        ])->values()->all();
        $this->action = url()->current();
        $this->carry = array_filter([
            'q' => trim((string) request()->query('q', '')),
            'sort' => ProductSort::named(request()->query('sort'))?->value ?? '',
        ], fn (string $value): bool => $value !== '');
        $this->categoryId = is_numeric(request()->query('category_id')) ? (int) request()->query('category_id') : null;
        $this->colourIds = array_values(array_map('intval', array_filter((array) request()->query('colour_ids', []), 'is_numeric')));
        $this->availableOnly = request()->boolean('available_only');

        if ($this->pricesVisible()) {
            $this->minPrice = $this->typedPrice(request()->query('min_price'));
            $this->maxPrice = $this->typedPrice(request()->query('max_price'));
        }
    }

    /** The price boxes wait for their own button; everything else applies at once. */
    public function updated(string $property): void
    {
        if (! in_array($property, ['minPrice', 'maxPrice'], true)) {
            $this->redirect($this->url());
        }
    }

    public function applyPrices(): void
    {
        if (! $this->pricesVisible()) {
            return;
        }

        $rupees = 'regex:/^\d{1,7}(\.\d{1,2})?$/';
        $this->validate(['minPrice' => ['nullable', $rupees], 'maxPrice' => ['nullable', $rupees]], [
            '*.regex' => 'Enter an amount in rupees, such as 500.',
        ]);

        $min = ProductFilters::rupees($this->minPrice);
        $max = ProductFilters::rupees($this->maxPrice);

        if ($min !== null && $max !== null && $max < $min) {
            $this->addError('maxPrice', 'The highest price cannot be below the lowest.');

            return;
        }

        $this->redirect($this->url());
    }

    public function clear(): void
    {
        $this->redirect($this->action);
    }

    public function render(): View
    {
        return view('storefront.livewire.shop-filters', ['pricesVisible' => $this->pricesVisible()]);
    }

    /**
     * The page URL for the current choices. Page is dropped: a narrower
     * result set rarely has the page the customer was on.
     */
    public function url(): string
    {
        $query = array_filter([
            ...$this->carry,
            'category_id' => $this->categoryId,
            'colour_ids' => $this->colourIds === [] ? null : array_values($this->colourIds),
            'available_only' => $this->availableOnly ? 1 : null,
            ...$this->priceQuery(),
        ], fn (mixed $value): bool => $value !== null);

        return $query === [] ? $this->action : $this->action.'?'.http_build_query($query);
    }

    /**
     * @return array<string, string|null>
     */
    private function priceQuery(): array
    {
        if (! $this->pricesVisible()) {
            return [];
        }

        return array_map(
            fn (string $typed): ?string => $this->typedPrice($typed) ?: null,
            ['min_price' => $this->minPrice, 'max_price' => $this->maxPrice],
        );
    }

    /** The amount as typed, or blank when it is not one. */
    private function typedPrice(mixed $value): string
    {
        return ProductFilters::rupees($value) === null ? '' : trim((string) $value);
    }

    /** Asked on every request: a sign-out or a withdrawn approval counts at once. */
    private function pricesVisible(): bool
    {
        return app(PriceAccess::class)->visible();
    }
}
