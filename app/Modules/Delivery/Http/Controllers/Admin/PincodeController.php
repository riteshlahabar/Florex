<?php

declare(strict_types=1);

namespace Florex\Delivery\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Delivery\Actions\SavePincodeAction;
use Florex\Delivery\Http\Requests\Admin\PincodeRequest;
use Florex\Delivery\Models\ServicePincode;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Serviceable PIN codes - business rule 2's entire configuration.
 *
 * Until this screen existed, adding a delivery area meant an INSERT by hand:
 * the storefront is PIN-gated, so FLOREX could not start serving a new locality
 * without someone at a database prompt.
 *
 * Deactivating rather than deleting is the only option offered on purpose. Past
 * orders snapshot their own PIN, so a deleted row would not corrupt history -
 * but a PIN removed and later re-added would lose its area name and charge, and
 * a deactivated one is the reversible version of the same decision.
 */
final class PincodeController extends Controller
{
    public function index(): View
    {
        return view('admin.delivery.pincodes', [
            // Deliberately NOT the repository's cached active() list: an admin
            // has to see the inactive ones in order to reactivate them.
            'pincodes' => ServicePincode::query()
                ->orderByDesc('is_active')
                ->orderBy('pincode')
                ->paginate(25),
        ]);
    }

    public function store(PincodeRequest $request, SavePincodeAction $save): RedirectResponse
    {
        $pincode = $save->handle(null, $request->pincodeAttributes());

        return back()->with('status', "PIN code {$pincode->pincode} added.");
    }

    public function update(
        PincodeRequest $request,
        ServicePincode $pincode,
        SavePincodeAction $save,
    ): RedirectResponse {
        $save->handle($pincode, $request->pincodeAttributes());

        return back()->with('status', "PIN code {$pincode->pincode} updated.");
    }

    /**
     * The toggle. Separate from update() because it is one click from a list
     * rather than a form submission, and it must not need every other field.
     */
    public function toggle(ServicePincode $pincode, SavePincodeAction $save): RedirectResponse
    {
        // Captured before the save. The Action refreshes the model, so reading
        // the flag afterwards would describe the new state as the old one and
        // report the opposite of what happened.
        $wasActive = (bool) $pincode->is_active;

        $save->handle($pincode, ['is_active' => ! $wasActive]);

        return back()->with('status', $wasActive
            ? "FLOREX no longer delivers to {$pincode->pincode}."
            : "FLOREX now delivers to {$pincode->pincode}.");
    }
}
