<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Requests\Admin\Concerns;

use App\Support\Money;
use Closure;
use Florex\Catalog\Data\VariantInput;
use Florex\Catalog\Enums\VariantUnit;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Repositories\ProductVariantRepository;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

/**
 * The variant rows of the product form: `variants[0][name]`, `variants[0][sku]`
 * and so on, with `default_variant` holding the key of the default row.
 *
 * **Money is entered in rupees and stored as integer paise**, converted once,
 * in variantInputs(). MRP and price are compared in paise by a closure, not
 * with `gte`, which compares two strings by their length.
 */
trait ValidatesVariantRows
{
    use ValidatesVariantPhotos;
    use ValidatesVariantQuantities;

    private const string RUPEES = '/^\d+(\.\d{1,2})?$/';

    private const int MAX_VARIANTS = 50;

    /**
     * A row left completely empty is not a variant. Only when editing: a new
     * product needs its first row filled in.
     */
    protected function dropBlankVariantRows(): void
    {
        if ($this->route('product') === null || ! is_array($this->input('variants'))) {
            return;
        }

        $this->merge(['variants' => array_filter(
            $this->input('variants'),
            fn (mixed $row, int|string $key): bool => ! is_array($row)
                || array_filter(Arr::only($row, ['id', 'name', 'sku', 'price', 'mrp'])) !== []
                || $this->newVariantPhotos($key) !== [],
            ARRAY_FILTER_USE_BOTH,
        )]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function variantRules(): array
    {
        $creating = $this->route('product') === null;

        return [
            'variants' => [...($creating ? ['required'] : ['sometimes']), 'array', 'max:'.self::MAX_VARIANTS, $this->numberedRows()],
            'variants.*' => ['array'],
            'variants.*.id' => $creating ? ['prohibited'] : ['nullable', 'integer', $this->ownVariant()],
            'variants.*.name' => ['required', 'string', 'min:1', 'max:120'],
            'variants.*.sku' => ['required', 'string', 'max:40', 'regex:/^[A-Z0-9]+(-[A-Z0-9]+)*$/', $this->freeSku()],
            // What one unit is: price and stock both count one of these.
            'variants.*.unit' => ['required', Rule::enum(VariantUnit::class)],
            // Both required: the discount is never entered, only worked out
            // from MRP and selling price.
            'variants.*.mrp' => ['required', 'regex:'.self::RUPEES],
            'variants.*.price' => ['required', 'regex:'.self::RUPEES, $this->notAboveMrp()],
            // Units on hand, and the number the page was opened with.
            'variants.*.stock' => ['nullable', 'integer', 'min:0', 'max:1000000', $this->coversReserved()],
            'variants.*.stock_was' => ['nullable', 'integer'],
            'variants.*.is_active' => ['nullable', 'boolean'],
            'variants.*.sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'default_variant' => ['nullable', $this->existingRow()],
            ...$this->variantQuantityRules(),
            ...$this->variantPhotoRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function variantMessages(): array
    {
        return [
            'variants.required' => 'Please add at least one variant. The price is on the variant.',
            'variants.max' => 'Save up to '.self::MAX_VARIANTS.' variants at a time.',
            'variants.*.name.required' => 'Please name the variant, e.g. "Bunch of 12".',
            'variants.*.name.max' => 'A variant name can be up to 120 characters.',
            'variants.*.sku.required' => 'Please enter a SKU for this variant.',
            'variants.*.sku.regex' => 'A SKU is uppercase letters, numbers and hyphens, e.g. FLO-ROSE-010-M.',
            'variants.*.sku.max' => 'A SKU can be up to 40 characters.',
            'variants.*.unit.required' => 'Please choose a unit - what one price buys, e.g. bundle or kg.',
            'variants.*.unit.enum' => 'Please choose a unit from the list.',
            'variants.*.mrp.required' => 'Please enter the MRP in rupees. Use the selling price if there is no discount.',
            'variants.*.mrp.regex' => 'An MRP is in rupees, e.g. 995 or 995.50.',
            'variants.*.price.required' => 'Please enter the selling price in rupees.',
            'variants.*.price.regex' => 'A price is in rupees, e.g. 795 or 795.50.',
            'variants.*.stock.integer' => 'Stock is a whole number of units, e.g. 40.',
            'variants.*.stock.min' => 'Stock cannot be negative. Enter 0 if there is none.',
            'variants.*.stock.max' => 'Stock can be up to 1000000.',
            'variants.*.sort_order.integer' => 'Order is a whole number.',
            'variants.*.sort_order.min' => 'Order cannot be negative.',
            ...$this->variantQuantityMessages(),
            ...$this->variantPhotoMessages(),
        ];
    }

    /**
     * The rows to save. Empty when the form carried no variants.
     *
     * @return array<int, VariantInput>
     */
    public function variantInputs(): array
    {
        $rows = $this->validated()['variants'] ?? [];
        $default = $this->validated()['default_variant'] ?? null;

        // Someone has to be the default on a new product: the first, unless
        // the admin chose another.
        if ($default === null && $this->route('product') === null) {
            $default = array_key_first($rows);
        }

        $inputs = [];

        foreach ($rows as $key => $row) {
            $inputs[] = new VariantInput(
                id: isset($row['id']) ? (int) $row['id'] : null,
                attributes: [
                    ...$this->variantAttributes($row),
                    ...($default === null ? [] : ['is_default' => (string) $key === (string) $default]),
                ],
                photoIds: $this->keptPhotoIds($row),
                photos: $this->newVariantPhotos($key),
            );
        }

        return $inputs;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function variantAttributes(array $row): array
    {
        $attributes = [
            'name' => trim((string) $row['name']),
            'sku' => (string) $row['sku'],
            'unit' => (string) $row['unit'],
            'price_paise' => Money::fromRupees((string) $row['price'])->paise,
            'mrp_paise' => Money::fromRupees((string) $row['mrp'])->paise,
            ...$this->variantQuantities($row),
        ];

        // Saved only when the admin changed it. Orders take stock down while
        // this page is open, and writing back the number it was opened with
        // would undo that.
        if (isset($row['stock']) && (! isset($row['stock_was']) || (int) $row['stock'] !== (int) $row['stock_was'])) {
            $attributes['stock'] = (int) $row['stock'];
        }

        if (isset($row['sort_order'])) {
            $attributes['sort_order'] = (int) $row['sort_order'];
        }

        // Absent means "leave it alone", never "off".
        if (isset($row['is_active'])) {
            $attributes['is_active'] = filter_var($row['is_active'], FILTER_VALIDATE_BOOLEAN);
        }

        return $attributes;
    }

    /** Row keys become element ids on the page, so they are plain numbers. */
    private function numberedRows(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            foreach (array_keys((array) $value) as $key) {
                if (! is_int($key)) {
                    $fail('The variants could not be read. Please reload the page and try again.');

                    return;
                }
            }
        };
    }

    private function existingRow(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_scalar($value) || ! array_key_exists((string) $value, (array) $this->input('variants'))) {
                $fail('Please choose which variant is the default.');
            }
        };
    }

    /** A variant of another product is never reachable from this form. */
    private function ownVariant(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $product = $this->route('product');

            if (! $product instanceof Product || ! $this->variantRepository()->belongsToProduct($product->id, (int) $value)) {
                $fail('That variant does not belong to this product. Please reload the page.');
            }
        };
    }

    /**
     * A count that was changed may not go below what orders are holding. The
     * Action checks again on the locked row.
     */
    private function coversReserved(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $row = (array) $this->input(str_replace('.stock', '', $attribute));

            $was = $row['stock_was'] ?? null;

            // The other rules report a malformed one; an unchanged one is not saved.
            if (! is_numeric($value) || ! is_numeric($row['id'] ?? null) || (is_numeric($was) && (int) $value === (int) $was)) {
                return;
            }

            $reserved = $this->variantRepository()->reservedStock((int) $row['id']);

            if ((int) $value < $reserved) {
                $fail("Stock cannot be below the {$reserved} reserved for orders.");
            }
        };
    }

    private function freeSku(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $key = explode('.', $attribute)[1];

            foreach ((array) $this->input('variants') as $other => $row) {
                if ((string) $other === $key) {
                    break;
                }

                if (($row['sku'] ?? null) === $value) {
                    $fail('Another variant in this form has the same SKU.');

                    return;
                }
            }

            if (is_scalar($value) && $this->variantRepository()->skuTaken((string) $value, (int) $this->input("variants.{$key}.id"))) {
                $fail('Another variant already uses that SKU.');
            }
        };
    }

    private function variantRepository(): ProductVariantRepository
    {
        return $this->container->make(ProductVariantRepository::class);
    }

    private function notAboveMrp(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $mrp = $this->input(str_replace('.price', '.mrp', $attribute));

            // The regex rules report a malformed one.
            foreach ([$value, $mrp] as $amount) {
                if (! is_string($amount) || preg_match(self::RUPEES, $amount) !== 1) {
                    return;
                }
            }

            if (Money::fromRupees($value)->paise > Money::fromRupees($mrp)->paise) {
                $fail('The selling price cannot be above the MRP.');
            }
        };
    }
}
