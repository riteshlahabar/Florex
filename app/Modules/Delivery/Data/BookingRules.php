<?php

declare(strict_types=1);

namespace Florex\Delivery\Data;

use App\Support\Dates;
use Carbon\CarbonImmutable;
use Florex\Delivery\Exceptions\DateNotEligibleException;
use Florex\Delivery\Exceptions\SlotUnavailableException;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Delivery\Support\SlotDateRange;

/**
 * **The one place that decides whether a date, or a slot on a date, can be
 * booked.** The product page, checkout, order placement, the API and an admin
 * reschedule all ask it (through LoadBookingRulesAction), so they cannot
 * disagree.
 *
 * A date: notice in days and the cut-off time, the booking window, the delivery
 * weekdays, closed days, and each product's lead time and dates. A slot: its
 * own date range, a closure on that date, and the notice in hours before it
 * starts. Capacity is not here - it is counted under a lock (ReserveSlotAction).
 */
final readonly class BookingRules
{
    /**
     * @param  array<string, mixed>  $closedDays  yyyy-mm-dd => anything
     * @param  array<string, int>  $closedSlots  "yyyy-mm-dd:slot id" => closure id
     */
    public function __construct(
        public DeliveryWindow $window,
        public DeliveryLimits $limits,
        private array $closedDays,
        private array $closedSlots,
    ) {}

    /** Why the date cannot be booked, or null when it can. */
    public function dateRefusal(CarbonImmutable $date): ?DateNotEligibleException
    {
        $day = (string) Dates::date($date);

        return match (true) {
            $this->window->isTooSoon($date) => $this->window->isPastCutoff
                ? DateNotEligibleException::afterCutoff((string) Dates::date($this->window->earliest))
                : DateNotEligibleException::tooSoon($this->window->minLeadDays),
            $this->window->isTooFar($date) => DateNotEligibleException::tooFar($this->window->maxAdvanceDays),
            ! $this->window->isDeliveryDay($date) => DateNotEligibleException::notADeliveryDay($date->format('l')),
            isset($this->closedDays[$date->format('Y-m-d')]) => DateNotEligibleException::blackedOut($day),
            default => $this->productRefusal($date, $day),
        };
    }

    /**
     * Why the slot cannot be booked on a date that can, or null when it can.
     */
    public function slotRefusal(DeliverySlot $slot, CarbonImmutable $date): ?SlotUnavailableException
    {
        if (! SlotDateRange::covers($slot, $date) || isset($this->closedSlots[$date->format('Y-m-d').':'.$slot->id])) {
            return SlotUnavailableException::notOnDate($slot->label, (string) Dates::date($date));
        }

        $starts = $date->startOfDay()->setTimeFromTimeString((string) $slot->start_time);

        return $this->window->noticeHours > 0 && $starts->lessThan($this->window->noticeEndsAt())
            ? SlotUnavailableException::tooSoon($slot->label, $this->window->noticeHours)
            : null;
    }

    /**
     * @throws DateNotEligibleException
     */
    public function assertDate(CarbonImmutable $date): void
    {
        if (($refusal = $this->dateRefusal($date)) !== null) {
            throw $refusal;
        }
    }

    /**
     * @throws SlotUnavailableException
     */
    public function assertSlot(DeliverySlot $slot, CarbonImmutable $date): void
    {
        if (($refusal = $this->slotRefusal($slot, $date)) !== null) {
            throw $refusal;
        }
    }

    /** Every item must suit the date; the first that does not is named. */
    private function productRefusal(CarbonImmutable $date, string $day): ?DateNotEligibleException
    {
        foreach ($this->limits->products as $product) {
            $earliest = $this->window->earliestAfter($product->leadTimeDays);

            if ($date->startOfDay()->lessThan($earliest)) {
                return DateNotEligibleException::productNeedsNotice($product->product, (string) Dates::date($earliest));
            }

            if (! $product->allowsDate($date)) {
                return DateNotEligibleException::productNotOnDate($product->product, $day);
            }
        }

        return null;
    }
}
