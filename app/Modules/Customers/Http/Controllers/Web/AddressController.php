<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Controllers\Web;

use Florex\Customers\Actions\CreateAddressAction;
use Florex\Customers\Actions\DeleteAddressAction;
use Florex\Customers\Actions\ListAddressesAction;
use Florex\Customers\Actions\SetDefaultAddressAction;
use Florex\Customers\Actions\UpdateAddressAction;
use Florex\Customers\Http\Requests\Web\AddressRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The customer's address book.
 *
 * Every Action takes the address id *and* the authenticated user's id and
 * resolves the pair itself, so an address belonging to someone else is simply
 * not found. That is the defence against IDOR on these /{address} routes, and
 * keeping it inside the Action means the API cannot forget it either.
 */
class AddressController
{
    public function index(Request $request, ListAddressesAction $listAddresses): View
    {
        return view('storefront.account.addresses', [
            'addresses' => $listAddresses->handle($request->user()->id),
        ]);
    }

    public function store(AddressRequest $request, CreateAddressAction $createAddress): RedirectResponse
    {
        $createAddress->handle($request->user()->id, $request->addressAttributes());

        return $this->backToBook('Address saved.');
    }

    public function update(
        int $address,
        AddressRequest $request,
        UpdateAddressAction $updateAddress,
    ): RedirectResponse {
        $updateAddress->handle($address, $request->user()->id, $request->addressAttributes());

        return $this->backToBook('Address updated.');
    }

    /**
     * Promote one address to the default. The Action clears the previous
     * default in the same transaction, so there is always exactly one.
     */
    public function makeDefault(
        int $address,
        Request $request,
        SetDefaultAddressAction $setDefault,
    ): RedirectResponse {
        $setDefault->handle($address, $request->user()->id);

        return $this->backToBook('Default delivery address updated.');
    }

    public function destroy(
        int $address,
        Request $request,
        DeleteAddressAction $deleteAddress,
    ): RedirectResponse {
        $deleteAddress->handle($address, $request->user()->id);

        return $this->backToBook('Address removed.');
    }

    private function backToBook(string $status): RedirectResponse
    {
        return redirect()
            ->route('account.addresses')
            ->with('status', $status);
    }
}
