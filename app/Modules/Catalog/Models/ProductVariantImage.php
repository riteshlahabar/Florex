<?php

declare(strict_types=1);

namespace Florex\Catalog\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One of a variant's photos (at most five, see SyncVariantPhotosAction).
 * The lowest `sort_order` is the variant's first photo.
 */
#[Fillable(['product_variant_id', 'path', 'sort_order'])]
class ProductVariantImage extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    /** @return BelongsTo<ProductVariant, $this> */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }
}
