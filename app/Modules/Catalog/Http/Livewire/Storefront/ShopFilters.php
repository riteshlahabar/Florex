<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Livewire\Storefront;

use Florex\Catalog\Data\CategoryLabels;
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

    /**
     * @param  Collection<int, mixed>  $categories
     * @param  Collection<int, mixed>  $colours
     */
    public function mount(Collection $categories, Collection $colours): void
    {
        $labels = CategoryLabels::for($categories);
        $this->categoryOptions = $categories->map(fn ($category): array => [
            'id' => (int) $category->id, 'name' => $labels[$category->id], 'count' => (int) $category->products_count,
        ])->values()->all();
        $this->colourOptions = $colours->map(fn ($colour): array => [
            'id' => (int) $colour->id, 'name' => (string) $colour->name, 'hex' => $colour->hex,
        ])->values()->all();
        $this->action = url()->current();
        $this->carry = array_filter([
            'q' => trim((string) request()->query('q', '')),
            'sort' => (string) request()->query('sort', ''),
        ], fn (string $value): bool => $value !== '');
        $this->categoryId = is_numeric(request()->query('category_id')) ? (int) request()->query('category_id') : null;
        $this->colourIds = array_values(array_map('intval', array_filter((array) request()->query('colour_ids', []), 'is_numeric')));
        $this->availableOnly = request()->boolean('available_only');
    }

    public function updated(): void
    {
        $this->redirect($this->url());
    }

    public function clear(): void
    {
        $this->redirect($this->action);
    }

    public function render(): View
    {
        return view('storefront.livewire.shop-filters');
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
        ], fn (mixed $value): bool => $value !== null);

        return $query === [] ? $this->action : $this->action.'?'.http_build_query($query);
    }
}
