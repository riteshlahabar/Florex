<?php

declare(strict_types=1);

namespace Florex\Content\Http\Resources;

use App\Support\Dates;
use Florex\Content\Models\Page;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A CMS page - about, contact, delivery, the policies.
 *
 * `body` is admin-authored HTML. It is sent as stored; escaping is the
 * client's job at render time, exactly as it is in Blade.
 *
 * @mixin Page
 */
final class PageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'title' => $this->title,
            'body' => $this->body,
            'updated_on' => Dates::date($this->updated_at),
            'meta' => [
                'title' => $this->meta_title ?? $this->title,
                'description' => $this->meta_description,
            ],
        ];
    }
}
