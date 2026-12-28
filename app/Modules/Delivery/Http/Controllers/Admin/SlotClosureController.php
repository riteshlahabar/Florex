<?php

declare(strict_types=1);

namespace Florex\Delivery\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Dates;
use Florex\Delivery\Actions\CloseSlotAction;
use Florex\Delivery\Actions\ReopenSlotAction;
use Florex\Delivery\Http\Requests\Admin\CloseSlotRequest;
use Florex\Delivery\Models\DeliverySlotClosure;
use Illuminate\Http\RedirectResponse;

/**
 * Closes one slot for one date, and opens it again, from the delivery calendar.
 */
final class SlotClosureController extends Controller
{
    public function store(CloseSlotRequest $request, CloseSlotAction $close): RedirectResponse
    {
        $date = $request->closedDate();
        $booked = $close->handle($date, $request->slotId());

        return back()->with('status', 'That slot is closed on '.Dates::date($date).'.'.match (true) {
            $booked === 0 => '',
            $booked === 1 => ' 1 order is already booked in it - contact the customer or move it.',
            default => " {$booked} orders are already booked in it - contact those customers or move them.",
        });
    }

    public function destroy(DeliverySlotClosure $closure, ReopenSlotAction $reopen): RedirectResponse
    {
        $reopen->handle($closure);

        return back()->with('status', 'That slot is open again on '.Dates::date($closure->date).'.');
    }
}
