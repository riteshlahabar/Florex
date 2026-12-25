<?php

declare(strict_types=1);

namespace Florex\Catalog\Models;

use Florex\Catalog\Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One level only: products are narrowed further by colour, not by
 * sub-categories (removed 18-12-2026).
 */
#[Fillable([
    'name', 'slug', 'image', 'description',
    'sort_order', 'show_in_menu', 'is_active', 'meta_title', 'meta_description', 'seo_text',
])]
#[UseFactory(CategoryFactory::class)]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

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

    /** @return HasMany<Product, $this> */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
