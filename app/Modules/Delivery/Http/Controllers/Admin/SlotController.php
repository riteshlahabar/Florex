<?php

declare(strict_types=1);

namespace Florex\Delivery\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Delivery\Actions\DeleteSlotAction;
use Florex\Delivery\Actions\SaveSlotAction;
use Florex\Delivery\Http\Requests\Admin\SlotRequest;
use Florex\Delivery\Models\DeliverySlot;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Delivery slots, their date range and capacity - business rule 4's
 * configuration. Each row has edit, delete (refused while an order uses the
 * slot) and the Active / Inactive switch.
 */
final class SlotController extends Controller
{
    public function index(): View
    {
        return view('admin.delivery.slots');
    }

    public function store(SlotRequest $request, SaveSlotAction $save): RedirectResponse
    {
        $slot = $save->handle(null, $request->slotAttributes());

        return back()->with('status', "Slot \"{$slot->label}\" added.");
    }

    public function edit(DeliverySlot $slot): View
    {
        return view('admin.delivery.slot-edit', ['slot' => $slot]);
    }

    public function update(SlotRequest $request, DeliverySlot $slot, SaveSlotAction $save): RedirectResponse
    {
        $slot = $save->handle($slot, $request->slotAttributes());

        return redirect()->route('admin.delivery.slots')->with('status', "Slot \"{$slot->label}\" updated.");
    }

    public function toggle(DeliverySlot $slot, SaveSlotAction $save): RedirectResponse
    {
        // Read before the save: the Action refreshes the model.
        $wasActive = (bool) $slot->is_active;

        $save->handle($slot, ['is_active' => ! $wasActive]);

        return back()->with('status', $wasActive
            ? "Slot \"{$slot->label}\" switched off. Orders already in it are unaffected."
            : "Slot \"{$slot->label}\" switched on.");
    }

    public function destroy(DeliverySlot $slot, DeleteSlotAction $delete): RedirectResponse
    {
        $label = $slot->label;

        $delete->handle($slot);

        return redirect()->route('admin.delivery.slots')->with('status', "Slot \"{$label}\" deleted.");
    }
}
