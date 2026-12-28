<?php

declare(strict_types=1);

namespace Florex\Delivery\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Api\ApiResponse;
use Florex\Delivery\Actions\AvailableDatesAction;
use Florex\Delivery\Actions\AvailableSlotsAction;
use Florex\Delivery\Actions\CheckServiceabilityAction;
use Florex\Delivery\Actions\FindPincodePlaceAction;
use Florex\Delivery\Contracts\ResolvesDeliveryLimits;
use Florex\Delivery\Data\SlotAvailability;
use Florex\Delivery\Http\Requests\AvailableDatesRequest;
use Florex\Delivery\Http\Requests\AvailableSlotsRequest;
use Florex\Delivery\Http\Requests\CheckPincodeRequest;
use Illuminate\Http\JsonResponse;

/**
 * Business rules 1, 2 and 4, as read-only questions the client asks before it
 * ever tries to place an order: can you deliver here, on which dates, in which
 * slots.
 *
 * None of these answers is binding. Every one of them is re-checked inside
 * PlaceOrderAction, because between asking and paying a PIN can be
 * deactivated, a date can be blacked out and the last slot can be taken.
 */
final class DeliveryController extends Controller
{
    /**
     * GET /delivery/check/{pincode} - rule 2.
     *
     * An unserviceable PIN is a 200 with `is_serviceable: false`, not an error:
     * the customer asked a fair question and got a true answer. The refusal
     * only becomes an error (PIN_NOT_SERVICEABLE) at placement.
     *
     * `district` and `state` say where the PIN is, so an address form can fill
     * them in; null when the PIN is not in the directory.
     */
    public function check(CheckPincodeRequest $request, CheckServiceabilityAction $checkServiceability, FindPincodePlaceAction $findPlace): JsonResponse
    {
        $result = $checkServiceability->handle($request->pincode());

        return ApiResponse::data([...$result->toArray(), ...$findPlace->handle($request->pincode())]);
    }

    /**
     * GET /delivery/dates - rule 1.
     *
     * Every date the booking rules allow for `?product=slug`, or for what is
     * in the signed-in caller's cart, less any date whose every slot is full.
     */
    public function dates(AvailableDatesRequest $request, AvailableDatesAction $availableDates, ResolvesDeliveryLimits $products): JsonResponse
    {
        return ApiResponse::data($availableDates->handle($request->limits($products)));
    }

    /**
     * GET /delivery/slots?date=dd-mm-yyyy - rule 4, for the same products.
     *
     * `remaining` is read live from the booking counter, never from cache, so a
     * slot that filled a second ago is not offered.
     */
    public function slots(AvailableSlotsRequest $request, AvailableSlotsAction $availableSlots, ResolvesDeliveryLimits $products): JsonResponse
    {
        $slots = $availableSlots->handle($request->deliveryDate(), $request->limits($products));

        return ApiResponse::data(
            array_map(fn (SlotAvailability $slot): array => $slot->toArray(), $slots),
        );
    }
}
