<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Resources;

use Florex\Catalog\Http\Resources\Concerns\PresentsProductPricing;
use Florex\Catalog\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A category, with its children when the caller asked for the tree.
 *
 * `children` and `product_count` appear only when they were loaded - a Resource
 * that lazy-loads them would turn one menu call into a query per category.
 *
 * @mixin Category
 */
final class CategoryResource extends JsonResource
{
    use PresentsProductPricing;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'image' => $this->imageUrl($this->image),
            'description' => $this->description,
            'children' => $this->whenLoaded(
                'children',
                fn () => self::collection($this->children)->resolve($request),
            ),
            'product_count' => $this->whenCounted('products'),
        ];
    }
}
