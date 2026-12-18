<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Resources;

use Florex\Catalog\Http\Resources\Concerns\PresentsProductPricing;
use Florex\Catalog\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A category. Categories are one flat level, but `children` is still sent as
 * an empty list: released app builds read it (customer_florex_app
 * `Category.fromJson`), so the shape stays the same.
 *
 * `product_count` appears only when it was counted - a Resource that counted
 * it itself would turn one menu call into a query per category.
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
            'children' => [],
            'product_count' => $this->whenCounted('products'),
        ];
    }
}
