<?php

declare(strict_types=1);

namespace Florex\Delivery\Actions;

use App\Support\Money;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Delivery\Data\ServiceabilityResult;
use Florex\Delivery\Repositories\IndiaPincodeRepository;
use Florex\Delivery\Repositories\PincodeRepository;
use Florex\Delivery\Repositories\ServiceAreaRepository;

/**
 * Rule 2. Called from the product page, from checkout, and again inside
 * PlaceOrderAction - the client-side result is advisory only, the authoritative
 * check is the one inside the order transaction.
 *
 * The most specific rule wins: a PIN on the PIN list (its own area name and
 * charge), else the PIN's city, else its state, else all of India - each from
 * service_areas, with the PIN's place looked up in India Post's directory.
 */
class CheckServiceabilityAction
{
    public function __construct(
        private readonly PincodeRepository $pincodes,
        private readonly IndiaPincodeRepository $directory,
        private readonly ServiceAreaRepository $areas,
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

        // A PIN India Post does not know cannot be placed in a city or state.
        $place = $this->directory->find($pincode);
        $area = $place === null ? null : $this->areas->bestMatchFor($place->district, $place->state);

        if ($place === null || $area === null) {
            return ServiceabilityResult::notServiceable($pincode);
        }

        return ServiceabilityResult::serviceable(
            $pincode,
            $place->district.', '.$place->state,
            $area->delivery_charge_paise ?? $this->defaultCharge(),
        );
    }

    private function defaultCharge(): Money
    {
        return Money::fromPaise($this->settings->integer('delivery.default_charge_paise', 0));
    }
}
