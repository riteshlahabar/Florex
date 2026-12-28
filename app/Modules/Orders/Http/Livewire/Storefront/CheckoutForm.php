<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Livewire\Storefront;

use Carbon\CarbonImmutable;
use Florex\Delivery\Actions\AvailableSlotsAction;
use Florex\Delivery\Data\SlotAvailability;
use Florex\Delivery\Exceptions\DateNotEligibleException;
use Florex\Orders\Support\DeliveryCalendar;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Checkout's delivery-schedule step: choosing a date loads that date's time
 * slots, live from the slot counters, with sold-out slots shown but not
 * selectable (rule 4).
 *
 * This is the part of the planned CheckoutForm that needs no payment
 * gateway. Placing the order - and the coupon, which is applied by the same
 * POST - waits on the Razorpay keys (rule 3).
 *
 * Without JS the date list posts back to /checkout as a GET with
 * `delivery_date`, and the slots for that date render server-side.
 */
class CheckoutForm extends Component
{
    /** @var array<int, array{date: string, iso: string}> */
    #[Locked]
    public array $dates = [];

    public string $deliveryDate = '';

    public ?int $slotId = null;

    /**
     * @param  array<int, array{date: string, iso: string}>  $dates  AvailableDatesAction's answer
     * @param  string|null  $selectedSlot  the slot of a refused attempt, kept if it can still be booked
     */
    public function mount(array $dates, AvailableSlotsAction $availableSlots, ?string $selected = null, ?string $selectedSlot = null): void
    {
        $this->dates = $dates;
        $this->deliveryDate = $this->isOffered((string) $selected) ? (string) $selected : '';

        foreach ($selectedSlot === null ? [] : $this->slotsFor($availableSlots) as $slot) {
            if ($slot->slotId === (int) $selectedSlot && $slot->isAvailable()) {
                $this->slotId = $slot->slotId;
            }
        }
    }

    /** The calendar month on show, Y-m. */
    public string $month = '';

    public function pickDate(string $iso): void
    {
        $this->deliveryDate = $iso;
        $this->updatedDeliveryDate();
    }

    public function showMonth(string $month): void
    {
        if ($this->calendar()->hasMonth($month)) {
            $this->month = $month;
        }
    }

    public function updatedDeliveryDate(): void
    {
        $this->slotId = null;
        $this->resetErrorBag();

        if (! $this->isOffered($this->deliveryDate)) {
            $this->deliveryDate = '';
        }
    }

    public function render(AvailableSlotsAction $availableSlots): View
    {
        $calendar = $this->calendar();
        $months = $calendar->months();

        if (! in_array($this->month, $months, true)) {
            $this->month = $this->deliveryDate !== '' ? substr($this->deliveryDate, 0, 7) : ($months[0] ?? '');
        }

        $index = (int) array_search($this->month, $months, true);

        return view('storefront.livewire.checkout-form', [
            'timeSlots' => $this->slotsFor($availableSlots),
            'calendarMonth' => $this->month === '' ? null : $calendar->month($this->month),
            'previousMonth' => $months[$index - 1] ?? null,
            'nextMonth' => $months[$index + 1] ?? null,
            'chosenLabel' => $this->deliveryDate === '' ? null : CarbonImmutable::parse($this->deliveryDate)->format('D, d-m-Y'),
        ]);
    }

    private function calendar(): DeliveryCalendar
    {
        return new DeliveryCalendar(array_column($this->dates, 'iso'));
    }

    /**
     * @return array<int, SlotAvailability>
     */
    private function slotsFor(AvailableSlotsAction $availableSlots): array
    {
        if ($this->deliveryDate === '') {
            return [];
        }

        try {
            return $availableSlots->handle(CarbonImmutable::parse($this->deliveryDate));
        } catch (DateNotEligibleException) {
            // The window moved since the page loaded (midnight passed); the
            // date list is stale rather than the customer wrong.
            return [];
        }
    }

    /**
     * Only a date AvailableDatesAction offered can be chosen - the list is
     * locked and already applies every booking rule, the cart's products' too.
     */
    private function isOffered(string $iso): bool
    {
        return $iso !== '' && in_array($iso, array_column($this->dates, 'iso'), true);
    }
}
