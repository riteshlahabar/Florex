<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Resources;

use App\Support\Dates;
use Florex\Catalog\Models\ProductQuestion;
use Florex\Catalog\Support\PublicAuthor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A published question and FLOREX's answer, if there is one. The customer shows
 * as first name and last initial; who answered is never sent.
 *
 * @mixin ProductQuestion
 */
final class ProductQuestionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'question' => $this->body,
            'author' => PublicAuthor::name($this->resource->relationLoaded('user') ? $this->user : null),
            'asked_on' => Dates::date($this->created_at),
            'asked_on_iso' => $this->created_at?->toAtomString(),
            'answer' => $this->answer,
            'answered_on' => Dates::date($this->answered_at),
            'answered_on_iso' => $this->answered_at?->toAtomString(),
        ];
    }
}
