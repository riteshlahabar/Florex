<?php

declare(strict_types=1);

namespace Florex\Catalog\Imports;

use App\Support\Admin\Import\Flag;
use App\Support\Dates;
use App\Support\Rules\IstDateTime;
use Closure;
use Florex\Catalog\Enums\ProductLabel;
use Florex\Catalog\Enums\VariantUnit;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Florex\Catalog\Support\DateList;
use Florex\Catalog\Support\QuantityRule;
use Florex\Delivery\Enums\DateRule;

/**
 * The columns of the products sheet, both ways: what the export writes and what
 * the import reads back, so the two cannot drift apart.
 *
 * A column missing from a file leaves its values alone. A blank cell clears an
 * optional value or puts the default back; a blank Yes/No cell is left alone.
 */
final class ProductSheet
{
    /** @var array<int, string> */
    public const array HEADINGS = [
        'Product', 'SKU', 'Category', 'Price (INR)', 'MRP (INR)', 'Unit', 'In stock', 'Rating', 'Featured', 'Status',
        'Flower type', 'Variety', 'Grade', 'Seasonal', 'Popular', 'Best selling',
        'Min quantity', 'Quantity step', 'Stems per pack', 'On sale from', 'On sale until',
        'Lead time (days)', 'Delivery date rule', 'Delivery dates', 'Page address', 'Page title', 'Page description',
    ];

    /** Sheet key => column, for plain text. */
    private const array TEXTS = [
        'flower_type' => 'flower_type', 'variety' => 'variety', 'grade' => 'grade',
        'page_title' => 'meta_title', 'page_description' => 'meta_description',
    ];

    /** Sheet key => column, for the sale schedule. */
    private const array MOMENTS = ['on_sale_from' => 'available_from', 'on_sale_until' => 'available_until'];

    /**
     * The cells after Status, for one product and the variant it quotes.
     *
     * @return array<int, string|int|null>
     */
    public static function details(Product $product, ?ProductVariant $variant): array
    {
        return [
            $product->flower_type,
            $product->variety,
            $product->grade,
            ...array_map(fn (ProductLabel $label): string => $product->getAttribute($label->column()) ? 'Yes' : 'No', ProductLabel::cases()),
            $variant?->min_quantity,
            $variant?->quantity_step,
            $variant?->stems_per_pack,
            Dates::dateTime($product->available_from),
            Dates::dateTime($product->available_until),
            $product->lead_time_days,
            $product->delivery_date_rule->label(),
            DateList::format($product->delivery_dates),
            $product->slug,
            $product->meta_title,
            $product->meta_description,
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'unit' => ['nullable', 'string', function (string $attribute, mixed $value, Closure $fail): void {
                if (VariantUnit::parse((string) $value) === null) {
                    $fail('Write one of '.implode(', ', VariantUnit::options()).' in the unit column, or leave it blank for piece.');
                }
            }],
            'flower_type' => ['nullable', 'string', 'max:80'],
            'variety' => ['nullable', 'string', 'max:80'],
            'grade' => ['nullable', 'string', 'max:40'],
            ...array_fill_keys(array_column(ProductLabel::cases(), 'value'), Flag::rule()),
            'min_quantity' => ['nullable', 'integer', 'between:1,'.QuantityRule::MAX],
            'quantity_step' => ['nullable', 'integer', 'between:1,'.QuantityRule::MAX],
            'stems_per_pack' => ['nullable', 'integer', 'between:1,10000'],
            'on_sale_from' => ['nullable', new IstDateTime],
            'on_sale_until' => ['nullable', new IstDateTime],
            'lead_time_days' => ['nullable', 'integer', 'between:0,365'],
            'delivery_date_rule' => ['nullable', 'string', function (string $attribute, mixed $value, Closure $fail): void {
                if (DateRule::parse((string) $value) === null) {
                    $fail('Delivery date rule is one of: '.implode(', ', DateRule::options()).'.');
                }
            }],
            'delivery_dates' => ['nullable', 'string', DateList::rule()],
            'page_address' => ['nullable', 'string', 'max:200', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/'],
            'page_title' => ['nullable', 'string', 'max:255'],
            'page_description' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'min_quantity.*' => 'Min quantity is a whole number from 1 to '.QuantityRule::MAX.'.',
            'quantity_step.*' => 'Quantity step is a whole number from 1 to '.QuantityRule::MAX.'.',
            'stems_per_pack.*' => 'Stems per pack is a whole number, or blank.',
            'lead_time_days.*' => 'Lead time (days) is a whole number from 0 to 365.',
            'page_address.regex' => 'A page address is small letters, numbers and hyphens, e.g. red-rose-bouquet.',
        ];
    }

    /**
     * The product's own values in a row.
     *
     * @param  array<string, string|null>  $row
     * @return array<string, mixed>
     */
    public static function productAttributes(array $row): array
    {
        $attributes = [];

        foreach (self::TEXTS as $cell => $column) {
            if (array_key_exists($cell, $row)) {
                $attributes[$column] = $row[$cell];
            }
        }

        foreach (ProductLabel::cases() as $label) {
            if (($row[$label->value] ?? null) !== null) {
                $attributes[$label->column()] = Flag::parse($row[$label->value]);
            }
        }

        foreach (self::MOMENTS as $cell => $column) {
            if (array_key_exists($cell, $row)) {
                $attributes[$column] = $row[$cell] === null ? null : Dates::parseDateTime($row[$cell]);
            }
        }

        if (array_key_exists('lead_time_days', $row)) {
            $attributes['lead_time_days'] = (int) $row['lead_time_days'];
        }

        if (array_key_exists('delivery_date_rule', $row)) {
            $rule = DateRule::parse((string) $row['delivery_date_rule']) ?? DateRule::Any;
            $attributes['delivery_date_rule'] = $rule;
            $attributes['delivery_dates'] = $rule === DateRule::Any ? null : DateList::parse($row['delivery_dates'] ?? null);
        }

        return $attributes;
    }

    /**
     * The quoted variant's values in a row.
     *
     * @param  array<string, string|null>  $row
     * @return array<string, VariantUnit|int|null>
     */
    public static function variantAttributes(array $row): array
    {
        $attributes = [];

        if (array_key_exists('unit', $row)) {
            $attributes['unit'] = VariantUnit::parse((string) $row['unit']) ?? VariantUnit::DEFAULT;
        }

        foreach (['min_quantity' => 1, 'quantity_step' => 1, 'stems_per_pack' => null] as $column => $blank) {
            if (array_key_exists($column, $row)) {
                $attributes[$column] = $row[$column] === null ? $blank : (int) $row[$column];
            }
        }

        return $attributes;
    }

    private function __construct() {}
}
