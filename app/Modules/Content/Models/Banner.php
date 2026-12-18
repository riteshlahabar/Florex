<?php

declare(strict_types=1);

namespace Florex\Content\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One slide of a banner slider section, uploaded on that section's form.
 * Title, subtitle and button come only from banners moved in from the old
 * Banners screen; new uploads show the section's title and subtitle.
 */
#[Fillable([
    'home_section_id', 'title', 'subtitle', 'image', 'mobile_image', 'cta_text', 'cta_link', 'sort_order',
])]
class Banner extends Model
{
    /**
     * @return BelongsTo<HomeSection, $this>
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(HomeSection::class, 'home_section_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'home_section_id' => 'integer',
            'sort_order' => 'integer',
        ];
    }
}
