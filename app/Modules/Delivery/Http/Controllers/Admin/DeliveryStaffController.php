<?php

declare(strict_types=1);

namespace Florex\Delivery\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Delivery\Actions\DeleteDeliveryStaffAction;
use Florex\Delivery\Actions\SaveDeliveryStaffAction;
use Florex\Delivery\Http\Requests\Admin\DeliveryStaffRequest;
use Florex\Delivery\Models\DeliveryStaff;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * The people who deliver orders. Giving them an order is Orders'
 * DeliveryAssignmentController.
 */
final class DeliveryStaffController extends Controller
{
    public function index(): View
    {
        return view('admin.delivery.staff');
    }

    public function store(DeliveryStaffRequest $request, SaveDeliveryStaffAction $save): RedirectResponse
    {
        $person = $save->handle(null, $request->staffAttributes());

        return back()->with('status', "{$person->label()} added.");
    }

    public function edit(DeliveryStaff $staff): View
    {
        return view('admin.delivery.staff-edit', ['person' => $staff]);
    }

    public function update(DeliveryStaffRequest $request, DeliveryStaff $staff, SaveDeliveryStaffAction $save): RedirectResponse
    {
        $person = $save->handle($staff, $request->staffAttributes());

        return redirect()->route('admin.delivery.staff')->with('status', "{$person->label()} updated.");
    }

    public function toggle(DeliveryStaff $staff, SaveDeliveryStaffAction $save): RedirectResponse
    {
        // Read before the save: the Action refreshes the model.
        $wasActive = (bool) $staff->is_active;

        $save->handle($staff, ['is_active' => ! $wasActive]);

        return back()->with('status', $wasActive
            ? "{$staff->label()} switched off. Orders already with them stay with them until you reassign them."
            : "{$staff->label()} switched on.");
    }

    public function destroy(DeliveryStaff $staff, DeleteDeliveryStaffAction $delete): RedirectResponse
    {
        $label = $staff->label();

        $delete->handle($staff);

        return redirect()->route('admin.delivery.staff')->with('status', "{$label} deleted.");
    }
}
