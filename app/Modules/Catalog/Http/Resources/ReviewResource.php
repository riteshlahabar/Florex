<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Resources;

use App\Support\Dates;
use Florex\Catalog\Models\Review;
use Florex\Catalog\Support\PublicAuthor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An approved review.
 *
 * The reviewer is shown by first name and a last initial, never the full name
 * and never the phone number - a product page is public, and the customer did
 * not consent to being identifiable on it.
 *
 * @mixin Review
 */
final class ReviewResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'rating' => $this->rating,
            'body' => $this->body,
            'author' => PublicAuthor::name($this->resource->relationLoaded('user') ? $this->user : null),
            // The reviewer actually bought it, which is worth more to a
            // shopper than the review text.
            'is_verified' => (bool) $this->is_verified,
            'posted_on' => Dates::date($this->created_at),
            'posted_on_iso' => $this->created_at?->toAtomString(),
        ];
    }
}
