<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Resources;

use Florex\Customers\Models\Address;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A saved delivery address.
 *
 * Serviceability is deliberately not reported here. A customer may save an
 * address FLOREX does not currently reach - the PIN is checked again at
 * checkout, and `GET /delivery/check/{pincode}` is what a form warns on.
 * Reporting it on the address would freeze an answer that changes when an
 * admin adds a PIN code.
 *
 * @mixin Address
 */
final class AddressResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label,
            'recipient_name' => $this->recipient_name,
            'recipient_phone' => $this->recipient_phone,
            'pincode' => $this->pincode,
            'area' => $this->area,
            'landmark' => $this->landmark,
            'full_address' => $this->full_address,
            // Added: the structured parts (null on addresses saved before them).
            'house_number' => $this->house_number,
            'street' => $this->street,
            'city' => $this->city,
            'state' => $this->state,
            'is_default' => (bool) $this->is_default,
        ];
    }
}
