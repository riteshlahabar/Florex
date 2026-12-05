<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Models\Product;
use Illuminate\Support\Facades\DB;

/**
 * Adds or edits a product, with its colour tags.
 *
 * One transaction, because the colours are part of the same decision: a product
 * saved with its `product_colour` rows half written would be filterable by a
 * colour it no longer claims, and nothing would error.
 *
 * `$colourIds === null` means "the form did not carry colours" and leaves them
 * alone; an **empty array** means "no colours", which is a real choice an admin
 * can make. Collapsing the two would clear every colour tag whenever a screen
 * that does not show them saves a product.
 */
class SaveProductAction
{
    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<int, int>|null  $colourIds
     */
    public function handle(?Product $product, array $attributes, ?array $colourIds = null): Product
    {
        return DB::transaction(function () use ($product, $attributes, $colourIds): Product {
            $product ??= new Product;

            $product->fill($attributes)->save();

            if ($colourIds !== null) {
                $product->colours()->sync($colourIds);
            }

            return $product->refresh();
        });
    }
}
