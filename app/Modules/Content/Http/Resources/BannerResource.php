<?php

declare(strict_types=1);

namespace Florex\Content\Http\Resources;

use Florex\Content\Models\Banner;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A hero slide. Liveness against starts_at/ends_at is decided in the
 * repository, so anything reaching this Resource is already live.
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
            'cta_text' => $this->cta_text,
            'cta_link' => $this->cta_link,
        ];
    }
}
