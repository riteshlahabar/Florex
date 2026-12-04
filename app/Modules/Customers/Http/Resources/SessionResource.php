<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Resources;

use App\Support\Dates;
use Florex\Customers\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * The answer to a sign-in or a refresh: the bearer token, when it dies, and who
 * it belongs to.
 *
 * The expiry is given in both shapes - `dd-mm-yyyy HH:mm` in IST to show, and
 * an ISO value to compare against - so the client schedules its refresh without
 * parsing a localised string.
 *
 * @property-read array{user: User, token: string, expires_at: Carbon} $resource
 */
final class SessionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Carbon $expiresAt */
        $expiresAt = $this->resource['expires_at'];

        return [
            'token' => $this->resource['token'],
            'token_type' => 'Bearer',
            'expires_at' => Dates::dateTime($expiresAt),
            'expires_at_iso' => $expiresAt->toAtomString(),
            'user' => (new UserResource($this->resource['user']))->resolve($request),
        ];
    }
}
