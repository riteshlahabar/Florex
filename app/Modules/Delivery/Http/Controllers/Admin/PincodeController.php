<?php

declare(strict_types=1);

namespace Florex\Delivery\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Delivery\Actions\DeletePincodeAction;
use Florex\Delivery\Actions\SavePincodeAction;
use Florex\Delivery\Http\Requests\Admin\PincodeRequest;
use Florex\Delivery\Models\ServicePincode;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Serviceable PIN codes - business rule 2's entire configuration.
 *
 * Each row has the standard admin actions: the Active / Inactive toggle, an
 * edit page and a guarded delete. A PIN that any order or saved address uses
 * cannot be deleted or renamed (see DeletePincodeAction / SavePincodeAction);
 * switching it off is the reversible version of the same decision.
 */
final class PincodeController extends Controller
{
    public function index(): View
    {
        return view('admin.delivery.pincodes');
    }

    public function store(PincodeRequest $request, SavePincodeAction $save): RedirectResponse
    {
        $pincode = $save->handle(null, $request->pincodeAttributes());

        return back()->with('status', "PIN code {$pincode->pincode} added.");
    }

    public function edit(ServicePincode $pincode): View
    {
        return view('admin.delivery.pincode-edit', ['pincode' => $pincode]);
    }

    public function update(
        PincodeRequest $request,
        ServicePincode $pincode,
        SavePincodeAction $save,
    ): RedirectResponse {
        $pincode = $save->handle($pincode, $request->pincodeAttributes());

        return redirect()->route('admin.delivery.pincodes')
            ->with('status', "PIN code {$pincode->pincode} updated.");
    }

    /**
     * The row's Active / Inactive switch. Separate from update() because it is
     * one click from a list and must not need every other field.
     */
    public function toggle(ServicePincode $pincode, SavePincodeAction $save): RedirectResponse
    {
        // Captured before the save. The Action refreshes the model, so reading
        // the flag afterwards would describe the new state as the old one.
        $wasActive = (bool) $pincode->is_active;

        $save->handle($pincode, ['is_active' => ! $wasActive]);

        return back()->with('status', $wasActive
            ? "FLOREX no longer delivers to {$pincode->pincode}."
            : "FLOREX now delivers to {$pincode->pincode}.");
    }

    public function destroy(ServicePincode $pincode, DeletePincodeAction $delete): RedirectResponse
    {
        $pin = $pincode->pincode;

        $delete->handle($pincode);

        return redirect()->route('admin.delivery.pincodes')->with('status', "PIN code {$pin} deleted.");
    }
}
