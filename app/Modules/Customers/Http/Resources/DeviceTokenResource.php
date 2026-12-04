<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Resources;

use App\Support\Dates;
use Florex\Customers\Models\DeviceToken;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A registered device.
 *
 * The token itself is deliberately not echoed back - the client already has it,
 * and a push token is a credential for reaching that device.
 *
 * @mixin DeviceToken
 */
final class DeviceTokenResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'platform' => $this->platform?->value,
            'app_version' => $this->app_version,
            'last_seen_at' => Dates::dateTime($this->last_seen_at),
        ];
    }
}
