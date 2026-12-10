<?php

declare(strict_types=1);

namespace Florex\Delivery\Actions;

use App\Support\Money;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Delivery\Data\ServiceabilityResult;
use Florex\Delivery\Repositories\PincodeRepository;

// SERVICE AREAS PAUSED (10-12-2026): city / state / all-India areas are built but
// switched off - FLOREX delivers only to the Nashik PIN list. To switch them back
// on, restore these imports, the two constructor arguments and the block in handle().
// use Florex\Delivery\Repositories\IndiaPincodeRepository;
// use Florex\Delivery\Repositories\ServiceAreaRepository;

/**
 * Rule 2. Called from the product page, from checkout, and again inside
 * PlaceOrderAction - the client-side result is advisory only, the authoritative
 * check is the one inside the order transaction.
 *
 * Only an active PIN on the admin PIN list is serviceable.
 */
class CheckServiceabilityAction
{
    public function __construct(
        private readonly PincodeRepository $pincodes,
        // private readonly IndiaPincodeRepository $directory,
        // private readonly ServiceAreaRepository $areas,
        private readonly SettingsRepository $settings,
    ) {}

    public function handle(string $pincode): ServiceabilityResult
    {
        $pincode = trim($pincode);
        $row = $this->pincodes->findActive($pincode);

        if ($row !== null) {
            return ServiceabilityResult::serviceable(
                $row->pincode,
                $row->area_name,
                $row->delivery_charge_paise ?? $this->defaultCharge(),
            );
        }

        // SERVICE AREAS PAUSED - most specific area wins: city, state, all India.
        // $place = $this->directory->find($pincode);
        // $area = $place === null ? null : $this->areas->bestMatchFor($place->district, $place->state);
        //
        // if ($place !== null && $area !== null) {
        //     return ServiceabilityResult::serviceable(
        //         $pincode,
        //         $place->district.', '.$place->state,
        //         $area->delivery_charge_paise ?? $this->defaultCharge(),
        //     );
        // }

        return ServiceabilityResult::notServiceable($pincode);
    }

    private function defaultCharge(): Money
    {
        return Money::fromPaise($this->settings->integer('delivery.default_charge_paise', 0));
    }
}
