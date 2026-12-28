<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Livewire\Admin;

use Florex\Catalog\Actions\FindPickerCategoriesAction;
use Florex\Catalog\Actions\FindPickerProductsAction;
use Florex\Catalog\Actions\SearchPickerCategoriesAction;
use Florex\Catalog\Actions\SearchPickerProductsAction;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The shared "which products" picker of the admin forms (offers, homepage
 * product carousels): a selection mode, a searchable Categories dropdown and
 * a searchable Products dropdown listing the chosen categories' products
 * (every product when none is), with removable chips in the order picked.
 *
 * It saves nothing. Hidden inputs, named by the subclass, carry the choice
 * into the page form's own POST, so that form's FormRequest stays the only
 * validator. The chosen ids are locked: they change only through the toggle
 * methods, which add an id only if it exists (Catalog's picker Actions).
 */
abstract class CatalogPicker extends Component
{
    /** Search results shown at most; more than this asks the admin to refine. */
    public const LIMIT = 50;

    private const SEARCH_MAX = 100;

    public string $selectionType = '';

    /** @var array<int, int> */
    #[Locked]
    public array $categoryIds = [];

    /** @var array<int, int> */
    #[Locked]
    public array $productIds = [];

    public string $categorySearch = '';

    public string $productSearch = '';

    /**
     * The failed save's messages by role (selection, categories, products),
     * read once from the session: this component's error bag is not the page's.
     *
     * @var array<string, string>
     */
    #[Locked]
    public array $fieldErrors = [];

    /**
     * Posted field names by role: `selection`, `categories`, `products`.
     *
     * @return array{selection: string, categories: string, products: string}
     */
    abstract protected function fields(): array;

    /**
     * mode => label, in the order offered.
     *
     * @return array<string, string>
     */
    abstract protected function types(): array;

    /** The heading over the mode box. */
    protected function label(): string
    {
        return 'Products shown';
    }

    /** The mode that hand-picks products. */
    abstract protected function manualType(): string;

    /** The mode that shows whole categories. */
    abstract protected function categoryType(): string;

    /**
     * Copy under the pickers: categories (manual / by category), products, and
     * the sentence for a mode with nothing to choose.
     *
     * `automatic_<mode>` overrides `automatic` for one mode.
     *
     * @return array<string, string>
     */
    abstract protected function help(): array;

    /**
     * Sets the starting mode and ids - the saved ones, or after a refused save
     * the posted ones (old input).
     *
     * @param  array<int, mixed>  $categoryIds
     * @param  array<int, mixed>  $productIds
     */
    protected function start(string $selection, array $categoryIds, array $productIds): void
    {
        $fields = $this->fields();
        $refill = session()->hasOldInput();

        $this->selectionType = $this->validType((string) ($refill ? old($this->dot($fields['selection']), $selection) : $selection));
        $this->categoryIds = $this->knownCategories($refill ? (array) old($this->dot($fields['categories']), []) : $categoryIds);
        $this->productIds = $this->knownProducts($refill ? (array) old($this->dot($fields['products']), []) : $productIds);
        $this->fieldErrors = $this->sessionErrors();
    }

    public function updatedSelectionType(string $value): void
    {
        $this->selectionType = $this->validType($value);
        unset($this->fieldErrors['selection']);
    }

    public function toggleCategory(int $id): void
    {
        $this->categoryIds = in_array($id, $this->categoryIds, true)
            ? array_values(array_diff($this->categoryIds, [$id]))
            : [...$this->categoryIds, ...$this->knownCategories([$id])];

        unset($this->fieldErrors['categories']);
    }

    public function toggleProduct(int $id): void
    {
        $this->productIds = in_array($id, $this->productIds, true)
            ? array_values(array_diff($this->productIds, [$id]))
            : [...$this->productIds, ...$this->knownProducts([$id])];

        unset($this->fieldErrors['products']);
    }

    public function render(
        SearchPickerCategoriesAction $searchCategories,
        SearchPickerProductsAction $searchProducts,
        FindPickerCategoriesAction $findCategories,
        FindPickerProductsAction $findProducts,
    ): View {
        $categoryOptions = $searchCategories->handle($this->term($this->categorySearch), self::LIMIT + 1);
        $productOptions = $this->selectionType === $this->manualType()
            ? $searchProducts->handle($this->categoryIds, $this->term($this->productSearch), self::LIMIT + 1)
            : collect();

        return view('admin.pickers.catalog.index', [
            'categoryOptions' => $categoryOptions->take(self::LIMIT),
            'moreCategories' => $categoryOptions->count() > self::LIMIT,
            'productOptions' => $productOptions->take(self::LIMIT),
            'moreProducts' => $productOptions->count() > self::LIMIT,
            'chosenCategories' => $findCategories->handle($this->categoryIds),
            'chosenProducts' => $findProducts->handle($this->productIds),
            'label' => $this->label(),
            'types' => $this->types(),
            'fields' => $this->fields(),
            'help' => $this->help(),
            'manual' => $this->selectionType === $this->manualType(),
            'byCategory' => $this->selectionType === $this->categoryType(),
        ]);
    }

    private function validType(string $value): string
    {
        return array_key_exists($value, $this->types()) ? $value : $this->manualType();
    }

    private function term(string $search): string
    {
        return mb_substr(trim($search), 0, self::SEARCH_MAX);
    }

    /** `config[product_ids]` -> `config.product_ids`, for old() and the error bag. */
    private function dot(string $name): string
    {
        return str_replace(['[', ']'], ['.', ''], $name);
    }

    /**
     * @param  array<int, mixed>  $ids
     * @return array<int, int>
     */
    protected function knownCategories(array $ids): array
    {
        $found = app(FindPickerCategoriesAction::class)->handle($this->intList($ids));

        return array_map(fn ($category): int => (int) $category->id, $found);
    }

    /**
     * @param  array<int, mixed>  $ids
     * @return array<int, int>
     */
    protected function knownProducts(array $ids): array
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

        $errorsFor = fn (string $name): string => $errors->first($this->dot($name)) ?: $errors->first($this->dot($name).'.*');

        return array_filter([
            'selection' => $errors->first($this->dot($this->fields()['selection'])),
            'categories' => $errorsFor($this->fields()['categories']),
            'products' => $errorsFor($this->fields()['products']),
        ]);
    }
}
