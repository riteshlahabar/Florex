<?php

declare(strict_types=1);

namespace Florex\Catalog\Imports;

use App\Support\Admin\Import\Flag;
use App\Support\Admin\Import\RowImporter;
use Florex\Catalog\Actions\SaveProductAction;
use Florex\Catalog\Actions\SetDisplayVariantUnitAction;
use Florex\Catalog\Enums\VariantUnit;
use Florex\Catalog\Repositories\Admin\ProductAdminRepository;
use Illuminate\Support\Str;

/**
 * Products from a sheet, matched on SKU - the key the client's stock sheets
 * already use.
 *
 * The export's price and stock columns are **read-only here** and ignored on
 * import: both belong to a variant, and a product row has no way to say which
 * variant a number is for. Both are edited on the product's variants.
 *
 * Unit is the exception: it is written to the variant the price column
 * describes (SetDisplayVariantUnitAction). Key or label, any case; blank is piece.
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
        private readonly SetDisplayVariantUnitAction $setUnit,
    ) {}

    public function headings(): array
    {
        return ['Product', 'SKU', 'Category', 'Price (INR)', 'MRP (INR)', 'Unit', 'In stock', 'Rating', 'Featured', 'Status'];
    }

    public function rules(): array
    {
        return [
            'product' => ['required', 'string', 'min:2', 'max:180'],
            'sku' => ['required', 'string', 'max:40', 'regex:/^[A-Z0-9]+(-[A-Z0-9]+)*$/'],
            'category' => ['required', 'string', $this->categories->rule()],
            'featured' => Flag::rule(),
            'status' => Flag::rule(),
            'unit' => ['nullable', 'string', function (string $attribute, mixed $value, \Closure $fail): void {
                if (VariantUnit::parse((string) $value) === null) {
                    $fail('Write one of '.implode(', ', VariantUnit::options()).' in the unit column, or leave it blank for piece.');
                }
            }],
        ];
    }

    public function messages(): array
    {
        return [
            'product.required' => 'Every row needs a product name.',
            'sku.required' => 'Every row needs a SKU, e.g. FLO-ROSE-010.',
            'sku.regex' => 'A SKU is capitals, numbers and hyphens, e.g. FLO-ROSE-010.',
            'category.required' => 'Every row needs a category.',
        ];
    }

    public function save(array $row): void
    {
        $existing = $this->products->findBySku((string) $row['sku']);

        $attributes = [
            'name' => $row['product'],
            'sku' => $row['sku'],
            'category_id' => $this->categories->resolve((string) $row['category']),
        ];

        if ($existing === null) {
            $attributes['slug'] = $this->freeSlug(Str::slug((string) $row['product']));
        }

        foreach (['featured' => 'is_featured', 'status' => 'is_active'] as $cell => $column) {
            if (($row[$cell] ?? null) !== null) {
                $attributes[$column] = Flag::parse($row[$cell]);
            }
        }

        $product = $this->save->handle($existing, $attributes);

        // Only when the sheet has the column: an older sheet without it
        // leaves every unit alone. A blank cell means piece.
        if (array_key_exists('unit', $row)) {
            $this->setUnit->handle($product, VariantUnit::parse((string) $row['unit']) ?? VariantUnit::DEFAULT);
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
