<?php

declare(strict_types=1);

namespace Florex\Catalog\Imports;

use App\Support\Admin\Import\Flag;
use App\Support\Admin\Import\RowImporter;
use Florex\Catalog\Actions\SaveProductAction;
use Florex\Catalog\Actions\SetDisplayVariantSellingAction;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Repositories\Admin\ProductAdminRepository;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Products from a sheet, matched on SKU - the key the client's stock sheets
 * already use.
 *
 * The export's price and stock columns are **read-only here** and ignored on
 * import: both belong to a variant, and a product row has no way to say which
 * variant a number is for. Both are edited on the product's variants.
 *
 * Unit, Min quantity, Quantity step and Stems per pack are the exceptions: they
 * are written to the variant the price column describes
 * (SetDisplayVariantSellingAction). ProductSheet reads the cells.
 *
 * The category cell holds the category name; ProductCategoryResolver also
 * reads the "Roses / Red" paths of sheets exported while sub-categories existed.
 */
final class ProductImporter implements RowImporter
{
    public function __construct(
        private readonly SaveProductAction $save,
        private readonly ProductCategoryResolver $categories,
        private readonly ProductAdminRepository $products,
        private readonly SetDisplayVariantSellingAction $setSelling,
    ) {}

    public function headings(): array
    {
        return ProductSheet::HEADINGS;
    }

    public function rules(): array
    {
        return [
            'product' => ['required', 'string', 'min:2', 'max:180'],
            'sku' => ['required', 'string', 'max:40', 'regex:/^[A-Z0-9]+(-[A-Z0-9]+)*$/'],
            'category' => ['required', 'string', $this->categories->rule()],
            'featured' => Flag::rule(),
            'status' => Flag::rule(),
            ...ProductSheet::rules(),
        ];
    }

    public function messages(): array
    {
        return [
            'product.required' => 'Every row needs a product name.',
            'sku.required' => 'Every row needs a SKU, e.g. FLO-ROSE-010.',
            'sku.regex' => 'A SKU is capitals, numbers and hyphens, e.g. FLO-ROSE-010.',
            'category.required' => 'Every row needs a category.',
            ...ProductSheet::messages(),
        ];
    }

    public function save(array $row): void
    {
        $existing = $this->products->findBySku((string) $row['sku']);

        $attributes = [
            'name' => $row['product'],
            'sku' => $row['sku'],
            'category_id' => $this->categories->resolve((string) $row['category']),
            ...ProductSheet::productAttributes($row),
        ];

        if (($row['page_address'] ?? null) !== null) {
            $attributes['slug'] = $this->ownSlug($row['page_address'], $existing);
        } elseif ($existing === null) {
            $attributes['slug'] = $this->freeSlug(Str::slug((string) $row['product']));
        }

        $this->checkDates($row, $attributes, $existing);

        foreach (['featured' => 'is_featured', 'status' => 'is_active'] as $cell => $column) {
            if (($row[$cell] ?? null) !== null) {
                $attributes[$column] = Flag::parse($row[$cell]);
            }
        }

        $product = $this->save->handle($existing, $attributes);

        $this->setSelling->handle($product, ProductSheet::variantAttributes($row));
    }

    /**
     * @throws ValidationException
     */
    private function ownSlug(string $slug, ?Product $existing): string
    {
        if ($existing?->slug !== $slug && $this->products->slugTaken($slug)) {
            throw ValidationException::withMessages(['file' => "The page address {$slug} is already used by another product."]);
        }

        return $slug;
    }

    /**
     * What one cell's rule cannot see: a schedule that ends before it starts,
     * and a date rule with no dates.
     *
     * @param  array<string, string|null>  $row
     * @param  array<string, mixed>  $attributes
     *
     * @throws ValidationException
     */
    private function checkDates(array $row, array $attributes, ?Product $existing): void
    {
        $from = array_key_exists('available_from', $attributes) ? $attributes['available_from'] : $existing?->available_from;
        $until = array_key_exists('available_until', $attributes) ? $attributes['available_until'] : $existing?->available_until;

        if ($from !== null && $until !== null && $until->lessThanOrEqualTo($from)) {
            throw ValidationException::withMessages(['file' => "{$row['sku']}: On sale until must be after On sale from."]);
        }

        if (($attributes['delivery_dates'] ?? null) === []) {
            throw ValidationException::withMessages(['file' => "{$row['sku']}: list at least one delivery date, or write Any delivery date."]);
        }
    }

    /**
     * Two products can share a name; they cannot share a slug.
     */
    private function freeSlug(string $base): string
    {
        $slug = $base;

        for ($n = 2; $this->products->slugTaken($slug); $n++) {
            $slug = "{$base}-{$n}";
        }

        return $slug;
    }
}
