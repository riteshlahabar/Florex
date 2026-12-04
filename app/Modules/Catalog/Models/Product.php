<?php

declare(strict_types=1);

namespace Florex\Catalog\Models;

use Florex\Catalog\Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Prices are not here: they live on the variant. rating_avg and rating_count are
 * denormalised aggregates, recalculated when a review is approved.
 */
#[Fillable([
    'category_id', 'name', 'slug', 'sku', 'description', 'care_instructions',
    'contains', 'is_featured', 'is_active', 'sort_order', 'meta_title', 'meta_description',
])]
#[UseFactory(ProductFactory::class)]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'contains' => 'array',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'rating_avg' => 'decimal:2',
            'rating_count' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return HasMany<ProductVariant, $this> */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    /** @return HasMany<ProductImage, $this> */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class);
    }

    /** @return BelongsToMany<Colour, $this> */
    public function colours(): BelongsToMany
    {
        return $this->belongsToMany(Colour::class, 'product_colour');
    }

    /** @return BelongsToMany<self, $this> */
    public function relatedProducts(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'related_products', 'product_id', 'related_product_id')
            ->withPivot('sort_order');
    }

    /** @return HasMany<Review, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }
}
