<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Requests\Admin\Concerns;

use Florex\Catalog\Support\QuantityRule;

/**
 * A variant row's minimum quantity, step and stems per pack.
 */
trait ValidatesVariantQuantities
{
    /**
     * @return array<string, array<int, mixed>>
     */
    protected function variantQuantityRules(): array
    {
        return [
            'variants.*.min_quantity' => ['nullable', 'integer', 'between:1,'.QuantityRule::MAX],
            'variants.*.quantity_step' => ['nullable', 'integer', 'between:1,'.QuantityRule::MAX],
            'variants.*.stems_per_pack' => ['nullable', 'integer', 'between:1,10000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function variantQuantityMessages(): array
    {
        $range = 'is a whole number from 1 to '.QuantityRule::MAX.'.';

        return [
            'variants.*.min_quantity.*' => "The minimum quantity {$range}",
            'variants.*.quantity_step.*' => "The quantity step {$range}",
            'variants.*.stems_per_pack.*' => 'Stems per pack is a whole number, e.g. 20. Leave it empty if it does not apply.',
        ];
    }

    /**
     * Only what the row carried: an absent field is left alone.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, int|null>
     */
    protected function variantQuantities(array $row): array
    {
        $attributes = [];

        foreach (['min_quantity' => 1, 'quantity_step' => 1, 'stems_per_pack' => null] as $field => $blank) {
            if (array_key_exists($field, $row)) {
                $attributes[$field] = $row[$field] === null ? $blank : (int) $row[$field];
            }
        }

        return $attributes;
    }
}
