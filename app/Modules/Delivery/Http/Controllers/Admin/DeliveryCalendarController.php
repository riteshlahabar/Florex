<?php

declare(strict_types=1);

namespace Florex\Delivery\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Dates;
use Carbon\CarbonImmutable;
use Florex\Delivery\Actions\BuildDeliveryMonthAction;
use Florex\Delivery\Actions\RemoveBlackoutDateAction;
use Florex\Delivery\Actions\SaveBlackoutDateAction;
use Florex\Delivery\Http\Requests\Admin\BlackoutDateRequest;
use Florex\Delivery\Models\DeliveryBlackoutDate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The delivery calendar (a month of slot load) and the blackout dates list.
 *
 * Blackouts can be deleted: a blackout is configuration, nothing references
 * it, and removing one simply reopens the date.
 */
final class DeliveryCalendarController extends Controller
{
    public function calendar(Request $request, BuildDeliveryMonthAction $build): View
    {
        $month = $this->month((string) $request->query('month', ''));

        return view('admin.delivery.calendar', [
            ...$build->handle($month),
            'nearPercent' => (int) setting('delivery.near_full_percent', '80'),
        ]);
    }

    public function blackouts(): View
    {
        return view('admin.delivery.blackouts');
    }

    public function store(BlackoutDateRequest $request, SaveBlackoutDateAction $save): RedirectResponse
    {
        $date = $request->blackoutDate();
        $booked = $save->handle($date, $request->reason());

        $message = Dates::date($date).' is now a closed day: no deliveries.';
        if ($booked > 0) {
            // Paid orders are never cancelled behind staff's back.
            $message .= $booked === 1
                ? ' 1 order is already booked for that day - contact the customer or move it.'
                : " {$booked} orders are already booked for that day - contact those customers or move them.";
        }

        return back()->with('status', $message);
    }

    public function destroy(DeliveryBlackoutDate $blackout, RemoveBlackoutDateAction $remove): RedirectResponse
    {
        $remove->handle($blackout);

        return back()->with('status', Dates::date($blackout->date).' is open for delivery again.');
    }

    /**
     * `?month=2027-02`; anything else falls back to this month (IST).
     */
    private function month(string $value): CarbonImmutable
    {
        if (preg_match('/^(20\d{2})-(0[1-9]|1[0-2])$/', $value) === 1) {
            return CarbonImmutable::createFromFormat('!Y-m', $value, 'Asia/Kolkata');
        }

        return Dates::today()->startOfMonth();
    }
}
