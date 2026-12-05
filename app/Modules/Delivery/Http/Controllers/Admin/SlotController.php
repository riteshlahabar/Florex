<?php

declare(strict_types=1);

namespace Florex\Delivery\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Delivery\Actions\SaveSlotAction;
use Florex\Delivery\Http\Requests\Admin\SlotRequest;
use Florex\Delivery\Models\DeliverySlot;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Delivery slots and their capacity - business rule 4's configuration.
 *
 * Capacity is the lever for a busy weekend, and until this screen existed it
 * could only be changed in SQL. There is no delete: `orders.delivery_slot_id`
 * is a restricting foreign key, so a slot with orders against it cannot be
 * removed - and a slot without any is still better deactivated than deleted,
 * because the label is copy a customer has read.
 */
final class SlotController extends Controller
{
    public function index(): View
    {
        return view('admin.delivery.slots', [
            // Inactive ones included: an admin needs to see a closed slot to
            // reopen it.
            'slots' => DeliverySlot::query()
                ->orderByDesc('is_active')
                ->orderBy('sort_order')
                ->orderBy('start_time')
                ->get(),
        ]);
    }

    public function store(SlotRequest $request, SaveSlotAction $save): RedirectResponse
    {
        $slot = $save->handle(null, $request->slotAttributes());

        return back()->with('status', "Slot \"{$slot->label}\" added.");
    }

    public function update(SlotRequest $request, DeliverySlot $slot, SaveSlotAction $save): RedirectResponse
    {
        $save->handle($slot, $request->slotAttributes());

        return back()->with('status', "Slot \"{$slot->label}\" updated.");
    }

    public function toggle(DeliverySlot $slot, SaveSlotAction $save): RedirectResponse
    {
        // Read before the save: the Action refreshes the model.
        $wasActive = (bool) $slot->is_active;

        $save->handle($slot, ['is_active' => ! $wasActive]);

        return back()->with('status', $wasActive
            ? "Slot \"{$slot->label}\" closed. Orders already in it are unaffected."
            : "Slot \"{$slot->label}\" reopened.");
    }
}
