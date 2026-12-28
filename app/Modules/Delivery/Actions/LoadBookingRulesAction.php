<?php

declare(strict_types=1);

namespace Florex\Delivery\Actions;

use Carbon\CarbonImmutable;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Delivery\Data\BookingRules;
use Florex\Delivery\Data\DeliveryLimits;
use Florex\Delivery\Data\DeliveryWindow;
use Florex\Delivery\Repositories\BlackoutDateRepository;
use Florex\Delivery\Repositories\SlotClosureRepository;

/**
 * Reads everything BookingRules needs, for one date or for the whole booking
 * window: two queries either way.
 */
class LoadBookingRulesAction
{
    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly BlackoutDateRepository $blackoutDates,
        private readonly SlotClosureRepository $slotClosures,
    ) {}

    /**
     * @param  CarbonImmutable|null  $date  one date, or null for the whole window
     */
    public function handle(DeliveryLimits $limits, ?CarbonImmutable $date = null): BookingRules
    {
        $window = DeliveryWindow::fromSettings($this->settings);
        $from = $date ?? $window->earliest;
        $to = $date ?? $window->latest;

        return new BookingRules(
            $window,
            $limits,
            $this->blackoutDates->betweenKeyed($from, $to),
            $this->slotClosures->betweenKeyed($from, $to),
        );
    }
}
