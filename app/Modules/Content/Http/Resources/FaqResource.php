<?php

declare(strict_types=1);

namespace Florex\Content\Http\Resources;

use Florex\Content\Models\Faq;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One question. The grouping by category is done by the Action, which returns
 * them keyed - so this stays a flat pair.
 *
 * @mixin Faq
 */
final class FaqResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'question' => $this->question,
            'answer' => $this->answer,
        ];
    }
}
