<?php

declare(strict_types=1);

namespace Florex\Catalog\Models;

use Florex\Catalog\Database\Factories\ProductFactory;
use Florex\Catalog\Enums\ProductImageKind;
use Florex\Catalog\Enums\ProductLabel;
use Florex\Delivery\Enums\DateRule;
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
 *
 * `archived_at` is not mass assignable: only ArchiveProductAction sets it.
 */
#[Fillable([
    'category_id', 'name', 'slug', 'sku', 'short_description', 'description', 'care_instructions',
    'tax_rate_bp', 'contains', 'flower_type', 'variety', 'grade',
    'is_featured', 'is_seasonal', 'is_popular', 'is_best_selling', 'is_active', 'available_from', 'available_until',
    'lead_time_days', 'delivery_date_rule', 'delivery_dates', 'sort_order', 'meta_title', 'meta_description',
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
            'is_seasonal' => 'boolean',
            'is_popular' => 'boolean',
            'is_best_selling' => 'boolean',
            'is_active' => 'boolean',
            'available_from' => 'immutable_datetime',
            'available_until' => 'immutable_datetime',
            'archived_at' => 'immutable_datetime',
            'lead_time_days' => 'integer',
            'delivery_date_rule' => DateRule::class,
            'delivery_dates' => 'array',
            'rating_avg' => 'decimal:2',
            'rating_count' => 'integer',
            'sort_order' => 'integer',
            'tax_rate_bp' => 'integer',
        ];
    }

    /**
     * Switched on, not archived and inside its sale schedule. The one PHP
     * definition; `FiltersSellable::whereOnSale()` is its SQL twin and must
     * stay in step with it.
     */
    public function isOnSale(): bool
    {
        return $this->is_active
            && $this->archived_at === null
            && ($this->available_from === null || ! $this->available_from->isFuture())
            && ($this->available_until === null || $this->available_until->isFuture());
    }

    /** @return array<int, ProductLabel> */
    public function labels(): array
    {
        return array_values(array_filter(
            ProductLabel::cases(),
            fn (ProductLabel $label): bool => (bool) $this->getAttribute($label->column()),
        ));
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
    /**
     * The desktop photos: the main desktop image first, then the desktop
     * gallery. Every `images->first()` in the shop is therefore the main image.
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)
            ->whereIn('kind', [ProductImageKind::MainDesktop->value, ProductImageKind::GalleryDesktop->value])
            ->orderByRaw('case when kind = ? then 0 else 1 end', [ProductImageKind::MainDesktop->value]);
    }

    /**
     * The phone photos: the main mobile image first, then the mobile gallery.
     * Empty means phones use the desktop photos, cropped to fit.
     */
    public function mobileImages(): HasMany
    {
        return $this->hasMany(ProductImage::class)
            ->whereIn('kind', [ProductImageKind::MainMobile->value, ProductImageKind::GalleryMobile->value])
            ->orderByRaw('case when kind = ? then 0 else 1 end', [ProductImageKind::MainMobile->value]);
    }

    /** Every photo of every kind - the admin's view. */
    public function allImages(): HasMany
    {
        return $this->hasMany(ProductImage::class);
    }

    /**
     * Scoped `/products/{product}/images/{image}` routes resolve against every
     * photo, not only the desktop ones `images()` returns, so a mobile photo
     * can be edited and removed too - still 404 for another product's photo.
     */
    public function resolveChildRouteBinding($childType, $value, $field): ?Model
    {
        if ($childType === 'image') {
            return $this->allImages()->where($field ?? 'id', $value)->first();
        }

        return parent::resolveChildRouteBinding($childType, $value, $field);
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
