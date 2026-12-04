<?php

declare(strict_types=1);

namespace Florex\Content\Models;

use Florex\Content\Enums\HomeSectionType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['type', 'title', 'subtitle', 'config', 'sort_order', 'is_active'])]
class HomeSection extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => HomeSectionType::class,
            'config' => 'array',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
