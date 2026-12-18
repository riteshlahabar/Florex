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
 * `is_active` is deliberately absent: a disabled customer is refused at
 * sign-in, so an authenticated caller is always active. `phone` is nullable
 * here because it is optional on an account - the email address is the
 * identity, and the delivery contact number belongs to the order.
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
            'email' => $this->email,
            'phone' => $this->phone,
            // Absolute, so the app can load it as is; null shows the initials.
            'avatar_url' => $this->avatar === null ? null : asset($this->avatar),
            'joined_on' => Dates::date($this->created_at),
            'joined_on_iso' => $this->created_at?->toAtomString(),
        ];
    }
}
