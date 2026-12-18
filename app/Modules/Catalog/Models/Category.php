<?php

declare(strict_types=1);

namespace Florex\Catalog\Models;

use Florex\Catalog\Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'parent_id', 'name', 'slug', 'image', 'description',
    'sort_order', 'show_in_menu', 'is_active', 'meta_title', 'meta_description',
])]
#[UseFactory(CategoryFactory::class)]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    public const PATH_SEPARATOR = ' / ';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'show_in_menu' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /** @return BelongsTo<self, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return HasMany<self, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /** @return HasMany<Product, $this> */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * "Roses / Red Roses", or just the name for a top-level category.
     */
    public function fullName(): string
    {
        return $this->parent === null
            ? $this->name
            : $this->parent->fullName().self::PATH_SEPARATOR.$this->name;
    }

    /**
     * The top-level category this one sits under - itself when it is one.
     */
    public function root(): self
    {
        return $this->parent?->root() ?? $this;
    }

    /**
     * Whether this is the category with that id, or sits anywhere under it.
     */
    public function isWithin(int $id): bool
    {
        return $this->id === $id || ($this->parent?->isWithin($id) ?? false);
    }
}
