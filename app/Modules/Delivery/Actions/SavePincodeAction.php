<?php

declare(strict_types=1);

namespace Florex\Delivery\Actions;

use Florex\Delivery\Models\ServicePincode;
use Florex\Delivery\Repositories\Admin\PincodeAdminRepository;
use Florex\Delivery\Repositories\PincodeRepository;
use Illuminate\Validation\ValidationException;

/**
 * Adds or edits a serviceable PIN code - rule 2's whole configuration.
 *
 * The cache invalidation is the reason this is an Action rather than a write in
 * a controller. `PincodeRepository::active()` is cached forever, so a PIN added
 * in admin would not appear in the storefront's serviceable list until
 * something else happened to clear it. Rule 2's authoritative check
 * (`findActive`) reads live, so a deactivated PIN is refused at checkout
 * immediately either way - but a customer being told FLOREX does not deliver to
 * an area it now serves is a lost order.
 *
 * A new PIN code is active unless told otherwise. Changing the PIN of an
 * existing row is refused once an order or saved address uses it.
 */
class SavePincodeAction
{
    public const string PIN_IN_USE = 'This PIN code is in use on orders or saved addresses, so it cannot be changed. Add the new PIN code instead.';

    public function __construct(
        private readonly PincodeRepository $pincodes,
        private readonly PincodeAdminRepository $admin,
    ) {}

    /**
     * @param  array{pincode?: string, area_name?: string, delivery_charge_paise?: int|null, is_active?: bool}  $attributes
     *
     * @throws ValidationException
     */
    public function handle(?ServicePincode $pincode, array $attributes): ServicePincode
    {
        if ($pincode === null) {
            $pincode = new ServicePincode;
            $attributes += ['is_active' => true];
        } else {
            $this->guardPinChange($pincode, $attributes['pincode'] ?? null);
        }

        $pincode->fill($attributes)->save();

        $this->pincodes->forget();

        return $pincode->refresh();
    }

    private function guardPinChange(ServicePincode $pincode, ?string $newPin): void
    {
        if ($newPin === null || $newPin === $pincode->pincode) {
            return;
        }

        if ($this->admin->isInUse($pincode->pincode)) {
            throw ValidationException::withMessages(['pincode' => self::PIN_IN_USE]);
        }
    }
}
