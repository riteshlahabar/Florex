<?php

declare(strict_types=1);

namespace Florex\Notifications\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Promotional opt-ins.
 *
 * Transactional notifications are deliberately absent rather than reported as
 * locked-on toggles: a switch the client can see is a switch somebody will try
 * to flip, and these concern money the customer has already paid.
 *
 * @property array<string, bool> $resource
 */
final class NotificationPreferenceResource extends JsonResource
{
    /**
     * @return array<string, bool>
     */
    public function toArray(Request $request): array
    {
        return [
            'promotional_push' => (bool) ($this->resource['promotional_push'] ?? false),
            'promotional_email' => (bool) ($this->resource['promotional_email'] ?? false),
        ];
    }
}
