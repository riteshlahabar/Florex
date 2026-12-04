<?php

declare(strict_types=1);

namespace Florex\Offers\Models;

use Florex\Offers\Enums\OfferSelectionType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A curated product grouping for the storefront Offers page. Display only - an
 * offer grants no discount by itself.
 */
#[Fillable([
    'title', 'slug', 'banner', 'description', 'selection_type', 'selection_config',
    'starts_at', 'ends_at', 'sort_order', 'is_active',
])]
class Offer extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'selection_type' => OfferSelectionType::class,
            'selection_config' => 'array',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
