<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Resources;

use App\Support\Dates;
use Florex\Customers\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The customer, as the app and the storefront see themselves.
 *
 * `firebase_uid` is deliberately absent - it is an internal join key and the
 * client has no use for it. `is_active` is absent too: a disabled customer is
 * refused at sign-in, so an authenticated caller is always active.
 *
 * @mixin User
 */
final class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'joined_on' => Dates::date($this->created_at),
            'joined_on_iso' => $this->created_at?->toAtomString(),
        ];
    }
}
