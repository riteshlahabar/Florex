<?php

declare(strict_types=1);

namespace Florex\Delivery\Actions;

use Florex\Delivery\Models\ServicePincode;
use Florex\Delivery\Repositories\PincodeRepository;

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
 */
class SavePincodeAction
{
    public function __construct(private readonly PincodeRepository $pincodes) {}

    /**
     * @param  array{pincode: string, area_name: string, delivery_charge_paise?: int|null, is_active?: bool}  $attributes
     */
    public function handle(?ServicePincode $pincode, array $attributes): ServicePincode
    {
        $pincode ??= new ServicePincode;

        $pincode->fill($attributes)->save();

        $this->pincodes->forget();

        return $pincode->refresh();
    }
}
