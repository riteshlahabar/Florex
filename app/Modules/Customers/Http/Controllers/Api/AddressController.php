<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Api\ApiResponse;
use Florex\Customers\Actions\CreateAddressAction;
use Florex\Customers\Actions\DeleteAddressAction;
use Florex\Customers\Actions\ListAddressesAction;
use Florex\Customers\Actions\SetDefaultAddressAction;
use Florex\Customers\Actions\UpdateAddressAction;
use Florex\Customers\Http\Requests\StoreAddressRequest;
use Florex\Customers\Http\Requests\UpdateAddressRequest;
use Florex\Customers\Http\Resources\AddressResource;
use Florex\Customers\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The customer's address book.
 *
 * `/addresses/{id}` is one of the API's IDOR surfaces. Every endpoint here
 * passes the authenticated customer's id to an Action that looks the address up
 * scoped to them and raises a not-found for anyone else's - so the answer is
 * **404, not 403**, because a 403 confirms the row exists.
 *
 * Nothing in this controller decides which address is the default, or promotes
 * a replacement when one is deleted. Those are rules and they live in the
 * Actions.
 */
final class AddressController extends Controller
{
    /**
     * GET /addresses - default first.
     */
    public function index(Request $request, ListAddressesAction $listAddresses): JsonResponse
    {
        return ApiResponse::data(
            AddressResource::collection($listAddresses->handle($this->callerId($request))),
        );
    }

    /**
     * POST /addresses
     *
     * The first address a customer saves becomes their default automatically -
     * the Action does that, so the client need not send `is_default: true` on
     * the first one.
     */
    public function store(StoreAddressRequest $request, CreateAddressAction $createAddress): JsonResponse
    {
        $address = $createAddress->handle(
            $this->callerId($request),
            $request->addressAttributes(),
        );

        return ApiResponse::created(new AddressResource($address));
    }

    /**
     * PATCH /addresses/{id}
     */
    public function update(
        UpdateAddressRequest $request,
        int $address,
        UpdateAddressAction $updateAddress,
    ): JsonResponse {
        $updated = $updateAddress->handle(
            $address,
            $this->callerId($request),
            $request->addressAttributes(),
        );

        return ApiResponse::data(new AddressResource($updated));
    }

    /**
     * DELETE /addresses/{id}
     *
     * If the deleted address was the default, the Action promotes another, so a
     * customer with addresses always has one selected at checkout.
     */
    public function destroy(Request $request, int $address, DeleteAddressAction $deleteAddress): JsonResponse
    {
        $deleteAddress->handle($address, $this->callerId($request));

        return ApiResponse::ok();
    }

    /**
     * POST /addresses/{id}/default
     */
    public function setDefault(
        Request $request,
        int $address,
        SetDefaultAddressAction $setDefaultAddress,
    ): JsonResponse {
        $updated = $setDefaultAddress->handle($address, $this->callerId($request));

        return ApiResponse::data(new AddressResource($updated));
    }

    private function callerId(Request $request): int
    {
        /** @var User $user */
        $user = $request->user();

        return (int) $user->getAuthIdentifier();
    }
}
