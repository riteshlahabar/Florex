<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Livewire\Storefront;

use Carbon\CarbonImmutable;
use Florex\Delivery\Actions\AvailableSlotsAction;
use Florex\Delivery\Data\SlotAvailability;
use Florex\Delivery\Exceptions\DateNotEligibleException;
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
     */
    public function mount(array $dates, ?string $selected = null): void
    {
        $this->dates = $dates;
        $this->deliveryDate = $this->isOffered((string) $selected) ? (string) $selected : '';
    }

    public function updatedDeliveryDate(): void
    {
        $this->slotId = null;

        if (! $this->isOffered($this->deliveryDate)) {
            $this->deliveryDate = '';
        }
    }

    public function render(AvailableSlotsAction $availableSlots): View
    {
        return view('storefront.livewire.checkout-form', [
            'timeSlots' => $this->slotsFor($availableSlots),
        ]);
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
     * Only a date AvailableDatesAction offered can be chosen - the list
     * already applies lead time, the booking window and blackout dates.
     */
    private function isOffered(string $iso): bool
    {
        return $iso !== '' && in_array($iso, array_column($this->dates, 'iso'), true);
    }
}
