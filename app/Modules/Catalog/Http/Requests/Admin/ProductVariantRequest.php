<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Requests\Admin;

use App\Support\Images\ImageStore;
use App\Support\Money;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

/**
 * A variant - the thing that actually carries a FLOREX price.
 *
 * **Money is entered in rupees and stored as integer paise**, converted once,
 * here. The browser submits `"795.50"`, and the project convention is integer
 * paise with no floats anywhere near a price, so the accessors below return
 * `int` and `MoneyCast` is handed an int.
 *
 * That conversion is at the **boundary accessor** on purpose, and the delivery
 * screens have the scar to show why: an `integer` rule accepts a numeric string
 * without converting it, `MoneyCast` refuses one, and every charge entered
 * through a form threw from inside Eloquent. A test passing an int is exactly
 * what made it invisible. Converting here means that if the conversion is ever
 * removed, the failure names this method rather than appearing several layers
 * down in a model.
 */
class ProductVariantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin') !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:1', 'max:120'],
            'sku' => [
                'required', 'string', 'max:40', 'regex:/^[A-Z0-9]+(-[A-Z0-9]+)*$/',
                Rule::unique('product_variants', 'sku')->ignore($this->route('variant')),
            ],
            // Rupees, as the admin types them. Two decimal places at most -
            // there is no third place in paise.
            'price' => ['required', 'regex:/^\d+(\.\d{1,2})?$/'],
            // The strike-through price. Null is meaningful: no MRP means no
            // discount badge, which is different from an MRP equal to price.
            //
            // Compared in paise by a closure rather than with `gte:price`.
            // Laravel's gte compares two *strings* by their length, so
            // price '9.99' against mrp '10' - a perfectly good 1p saving -
            // would be refused for having fewer characters, while a genuinely
            // inverted pair of equal length would sail through.
            // Required: every variant shows its MRP, and the discount is
            // worked out from MRP and selling price - never typed separately.
            'mrp' => ['required', 'regex:/^\d+(\.\d{1,2})?$/', $this->notBelowPrice()],
            'image_file' => ImageStore::rules(),
            'remove_image' => ['nullable', 'boolean'],
            // An indicative count, never a gate on selling - rule 5 keeps the
            // human confirmation step in charge of whether a sale happens.
            'stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'is_default' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Please name the variant, e.g. "Bunch of 12".',
            'sku.required' => 'Please enter a SKU for this variant.',
            'sku.regex' => 'A SKU is uppercase letters, numbers and hyphens, e.g. FLO-ROSE-010-M.',
            'sku.unique' => 'Another variant already uses that SKU.',
            'price.required' => 'Please enter the selling price in rupees.',
            'mrp.required' => 'Please enter the MRP in rupees. Use the selling price if there is no discount.',
            ...ImageStore::messages('image_file', 'Variant image'),
            'price.regex' => 'A price is in rupees, e.g. 795 or 795.50.',
            'mrp.regex' => 'An MRP is in rupees, e.g. 995 or 995.50.',
            'stock.integer' => 'Stock is a whole number of units, e.g. 40.',
            'stock.min' => 'Stock cannot be negative. Enter 0 if there is none.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function variantAttributes(): array
    {
        /** @var array<string, mixed> $validated */
        $validated = $this->validated();

        $attributes = [
            'name' => trim((string) $validated['name']),
            'sku' => strtoupper((string) $validated['sku']),
            'price_paise' => $this->pricePaise(),
            'mrp_paise' => $this->mrpPaise(),
        ];

        // Only when the field was submitted. The toggle route posts no
        // stock, and an absent field must not reset a count to 0.
        if (array_key_exists('stock', $validated) && $validated['stock'] !== null && $validated['stock'] !== '') {
            $attributes['stock'] = (int) $validated['stock'];
        }

        if (array_key_exists('sort_order', $validated)) {
            $attributes['sort_order'] = (int) ($validated['sort_order'] ?? 0);
        }

        foreach (['is_default', 'is_active'] as $flag) {
            if (array_key_exists($flag, $validated)) {
                $attributes[$flag] = $this->boolean($flag);
            }
        }

        return $attributes;
    }

    /**
     * "The MRP is not below the price", in paise.
     *
     * @return Closure(string, mixed, Closure): void
     */
    private function notBelowPrice(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $price = $this->input('price');

            // Both sides have to be well-formed before a comparison means
            // anything; the regex rules report a malformed one.
            if (! is_string($value) || ! is_string($price)
                || preg_match('/^\d+(\.\d{1,2})?$/', $value) !== 1
                || preg_match('/^\d+(\.\d{1,2})?$/', $price) !== 1) {
                return;
            }

            if (Money::fromRupees($value)->paise < Money::fromRupees($price)->paise) {
                $fail('The MRP cannot be lower than the price - that would show as a negative discount.');
            }
        };
    }

    /**
     * Integer paise. Never a float, and never the string the browser sent.
     */
    public function pricePaise(): int
    {
        return Money::fromRupees((string) $this->validated()['price'])->paise;
    }

    public function mrpPaise(): ?int
    {
        $mrp = $this->validated()['mrp'] ?? null;

        return $mrp === null || $mrp === '' ? null : Money::fromRupees((string) $mrp)->paise;
    }

    public function variantImage(): ?UploadedFile
    {
        $file = $this->file('image_file');

        return $file instanceof UploadedFile ? $file : null;
    }
}
