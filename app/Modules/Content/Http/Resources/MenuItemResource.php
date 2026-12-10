<?php

declare(strict_types=1);

namespace Florex\Content\Http\Resources;

use Florex\Content\Models\MenuItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One navigation entry. Children appear only when they were eager-loaded, so a
 * menu is one query however deep it is drawn.
 *
 * @mixin MenuItem
 */
final class MenuItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label,
            'url' => $this->url,
            // One of Florex\Content\Enums\MenuIcon's values, or null for none.
            'icon' => $this->icon?->value,
            'children' => $this->whenLoaded(
                'children',
                fn () => self::collection($this->children)->resolve($request),
            ),
        ];
    }
}
