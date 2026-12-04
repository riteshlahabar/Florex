<?php

declare(strict_types=1);

namespace Florex\Delivery\Actions;

use App\Support\Dates;
use Carbon\CarbonImmutable;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Delivery\Data\DeliveryWindow;
use Florex\Delivery\Exceptions\DateNotEligibleException;
use Florex\Delivery\Repositories\BlackoutDateRepository;

/**
 * Rule 1 for a single date: minimum lead time, maximum advance window, and the
 * admin blackout list. Validated server-side, never only in the date picker.
 */
class ValidateDeliveryDateAction
{
    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly BlackoutDateRepository $blackoutDates,
    ) {}

    /**
     * @throws DateNotEligibleException
     */
    public function handle(CarbonImmutable $date): CarbonImmutable
    {
        $date = $date->setTimezone(Dates::TIMEZONE)->startOfDay();
        $window = DeliveryWindow::fromSettings($this->settings);

        if ($window->isTooSoon($date)) {
            throw DateNotEligibleException::tooSoon($window->minLeadDays);
        }

        if ($window->isTooFar($date)) {
            throw DateNotEligibleException::tooFar($window->maxAdvanceDays);
        }

        if ($this->blackoutDates->isBlackedOut($date)) {
            throw DateNotEligibleException::blackedOut((string) Dates::date($date));
        }

        return $date;
    }
}
