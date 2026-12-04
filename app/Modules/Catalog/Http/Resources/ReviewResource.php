<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Resources;

use App\Support\Dates;
use Florex\Catalog\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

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
            'author' => $this->authorName(),
            // The reviewer actually bought it, which is worth more to a
            // shopper than the review text.
            'is_verified' => (bool) $this->is_verified,
            'posted_on' => Dates::date($this->created_at),
            'posted_on_iso' => $this->created_at?->toAtomString(),
        ];
    }

    private function authorName(): string
    {
        if (! $this->resource->relationLoaded('user') || $this->user === null) {
            return 'FLOREX customer';
        }

        $parts = preg_split('/\s+/', trim((string) $this->user->name)) ?: [];
        $first = $parts[0] ?? '';

        if ($first === '') {
            return 'FLOREX customer';
        }

        $surname = count($parts) > 1 ? ' '.Str::upper(Str::substr((string) end($parts), 0, 1)).'.' : '';

        return $first.$surname;
    }
}
