<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Cart\Actions\CalculateCartTotalsAction;
use Florex\Cart\Data\CartTotals;
use Florex\Cart\Models\Cart;
use Florex\Customers\Models\Address;
use Illuminate\Support\Collection;

/**
 * The cart's totals for each saved address. The delivery charge belongs to the
 * PIN, so the amount shown has to follow the address the customer chooses.
 * A preview only: PlaceOrderAction re-prices the order and refuses a total the
 * customer was not shown.
 */
class CheckoutTotalsAction
{
    public function __construct(private readonly CalculateCartTotalsAction $calculateTotals) {}

    /**
     * @param  Collection<int, Address>  $addresses
     * @return array<int, CartTotals> keyed by address id
     */
    public function handle(Cart $cart, Collection $addresses): array
    {
        $byPincode = [];
        $totals = [];

        foreach ($addresses as $address) {
            $byPincode[$address->pincode] ??= $this->calculateTotals->handle($cart, $address->pincode);
            $totals[$address->id] = $byPincode[$address->pincode];
        }

        return $totals;
    }
}
