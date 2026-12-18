<?php

declare(strict_types=1);

namespace Florex\Offers\Http\Livewire\Admin;

use Florex\Admin\Enums\AdminAbility;
use Florex\Catalog\Actions\FindPickerCategoriesAction;
use Florex\Catalog\Actions\FindPickerProductsAction;
use Florex\Catalog\Actions\SearchPickerCategoriesAction;
use Florex\Catalog\Actions\SearchPickerProductsAction;
use Florex\Catalog\Data\CategorySelection;
use Florex\Offers\Enums\OfferSelectionType;
use Florex\Offers\Models\Offer;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The "Products shown" part of the Add / Edit offer form: the selection type,
 * a searchable Categories dropdown and a searchable Products dropdown that
 * lists the products of the chosen categories (every product when none is).
 *
 * It saves nothing. Hidden `category_ids[]` / `product_ids[]` inputs carry the
 * choice into the form's normal POST, so one Save stores everything and
 * `OfferRequest` stays the only validator. The chosen ids are locked: they
 * change only through the toggle methods, which add an id only if it exists.
 */
class OfferProductPicker extends Component
{
    /** Search results shown at most; more than this asks the admin to refine. */
    public const LIMIT = 50;

    private const SEARCH_MAX = 100;

    public string $selectionType = 'manual';

    /** @var array<int, int> */
    #[Locked]
    public array $categoryIds = [];

    /** @var array<int, int> */
    #[Locked]
    public array $productIds = [];

    public string $categorySearch = '';

    public string $productSearch = '';

    /**
     * The failed save's messages, read once from the session: this component's
     * own error bag is not the page's.
     *
     * @var array<string, string>
     */
    #[Locked]
    public array $fieldErrors = [];

    public function boot(): void
    {
        abort_unless((bool) auth('admin')->user()?->can(AdminAbility::ManageOffers), 403);
    }

    public function mount(?Offer $offer = null): void
    {
        $config = $offer?->selection_config ?? [];
        $refill = session()->hasOldInput();

        $this->selectionType = $this->validType((string) ($refill
            ? old('selection_type', 'manual')
            : ($offer?->selection_type?->value ?? 'manual')));

        $this->categoryIds = $this->knownCategories($refill ? (array) old('category_ids', []) : CategorySelection::fromConfig($config));
        $this->productIds = $this->knownProducts($refill ? (array) old('product_ids', []) : (array) ($config['product_ids'] ?? []));
        $this->fieldErrors = $this->sessionErrors();
    }

    public function updatedSelectionType(string $value): void
    {
        $this->selectionType = $this->validType($value);
        unset($this->fieldErrors['selection_type']);
    }

    public function toggleCategory(int $id): void
    {
        $this->categoryIds = in_array($id, $this->categoryIds, true)
            ? array_values(array_diff($this->categoryIds, [$id]))
            : [...$this->categoryIds, ...$this->knownCategories([$id])];

        unset($this->fieldErrors['category_ids']);
    }

    public function toggleProduct(int $id): void
    {
        $this->productIds = in_array($id, $this->productIds, true)
            ? array_values(array_diff($this->productIds, [$id]))
            : [...$this->productIds, ...$this->knownProducts([$id])];

        unset($this->fieldErrors['product_ids']);
    }

    public function render(
        SearchPickerCategoriesAction $searchCategories,
        SearchPickerProductsAction $searchProducts,
        FindPickerCategoriesAction $findCategories,
        FindPickerProductsAction $findProducts,
    ): View {
        $categoryOptions = $searchCategories->handle($this->term($this->categorySearch), self::LIMIT + 1);
        $productOptions = $this->selectionType === OfferSelectionType::Manual->value
            ? $searchProducts->handle($this->categoryIds, $this->term($this->productSearch), self::LIMIT + 1)
            : collect();

        return view('admin.offers.collections.picker.index', [
            'categoryOptions' => $categoryOptions->take(self::LIMIT),
            'moreCategories' => $categoryOptions->count() > self::LIMIT,
            'productOptions' => $productOptions->take(self::LIMIT),
            'moreProducts' => $productOptions->count() > self::LIMIT,
            'chosenCategories' => $findCategories->handle($this->categoryIds),
            'chosenProducts' => $findProducts->handle($this->productIds),
            'types' => [
                'manual' => 'Hand-picked products',
                'category' => 'Products from categories',
                'newest' => 'Newest flowers',
                'featured' => 'Featured flowers',
            ],
        ]);
    }

    private function validType(string $value): string
    {
        return OfferSelectionType::tryFrom($value)?->value ?? OfferSelectionType::Manual->value;
    }

    private function term(string $search): string
    {
        return mb_substr(trim($search), 0, self::SEARCH_MAX);
    }

    /**
     * @param  array<int, mixed>  $ids
     * @return array<int, int>
     */
    private function knownCategories(array $ids): array
    {
        $found = app(FindPickerCategoriesAction::class)->handle($this->intList($ids));

        return array_map(fn ($category): int => (int) $category->id, $found);
    }

    /**
     * @param  array<int, mixed>  $ids
     * @return array<int, int>
     */
    private function knownProducts(array $ids): array
    {
        $found = app(FindPickerProductsAction::class)->handle($this->intList($ids));

        return array_map(fn ($product): int => (int) $product->id, $found);
    }

    /**
     * @param  array<int, mixed>  $ids
     * @return array<int, int>
     */
    private function intList(array $ids): array
    {
        return array_values(array_unique(array_filter(array_map(
            fn (mixed $id): int => is_numeric($id) ? (int) $id : 0,
            $ids,
        ))));
    }

    /**
     * @return array<string, string>
     */
    private function sessionErrors(): array
    {
        $errors = session('errors')?->getBag('default');

        if ($errors === null) {
            return [];
        }

        return array_filter([
            'selection_type' => $errors->first('selection_type'),
            'category_ids' => $errors->first('category_ids') ?: $errors->first('category_ids.*'),
            'product_ids' => $errors->first('product_ids') ?: $errors->first('product_ids.*'),
        ]);
    }
}
