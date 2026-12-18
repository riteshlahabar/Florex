<?php

declare(strict_types=1);

namespace Florex\Content\Http\Resources;

use Florex\Content\Models\Banner;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A slide of a banner slider section. The field names are the ones the app
 * already reads; title, subtitle and button are the banner's own, null when
 * empty (HomeSectionResource fills title and subtitle from the section).
 *
 * @mixin Banner
 */
final class BannerResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'subtitle' => $this->subtitle,
            'image' => $this->image === null ? null : asset($this->image),
            // The phone image, or the desktop one when none was uploaded.
            'mobile_image' => ($this->mobile_image ?? $this->image) === null ? null : asset($this->mobile_image ?? $this->image),
            'cta_text' => $this->cta_text,
            'cta_link' => $this->cta_link,
        ];
    }
}
