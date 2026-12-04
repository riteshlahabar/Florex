<?php

declare(strict_types=1);

namespace Florex\Delivery\Actions;

use App\Support\Money;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Delivery\Data\ServiceabilityResult;
use Florex\Delivery\Repositories\PincodeRepository;

/**
 * Rule 2. Called from the product page, from checkout, and again inside
 * PlaceOrderAction - the client-side result is advisory only, the authoritative
 * check is the one inside the order transaction.
 */
class CheckServiceabilityAction
{
    public function __construct(
        private readonly PincodeRepository $pincodes,
        private readonly SettingsRepository $settings,
    ) {}

    public function handle(string $pincode): ServiceabilityResult
    {
        $pincode = trim($pincode);
        $row = $this->pincodes->findActive($pincode);

        if ($row === null) {
            return ServiceabilityResult::notServiceable($pincode);
        }

        return ServiceabilityResult::serviceable(
            $row->pincode,
            $row->area_name,
            $row->delivery_charge_paise ?? $this->defaultCharge(),
        );
    }

    private function defaultCharge(): Money
    {
        return Money::fromPaise($this->settings->integer('delivery.default_charge_paise', 0));
    }
}
