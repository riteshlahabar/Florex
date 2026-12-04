<?php

declare(strict_types=1);

namespace Florex\Delivery\Data;

use App\Support\Dates;
use Carbon\CarbonImmutable;
use Florex\Content\Repositories\SettingsRepository;

/**
 * Rule 1: the bookable date range. Both ends are admin-configured settings, and
 * all of the maths is done on the IST calendar - reading "today" from a UTC
 * clock would shift a customer delivery by a day between 00:00 and 05:30 IST.
 */
final readonly class DeliveryWindow
{
    public function __construct(
        public CarbonImmutable $earliest,
        public CarbonImmutable $latest,
        public int $minLeadDays,
        public int $maxAdvanceDays,
    ) {}

    public static function fromSettings(SettingsRepository $settings): self
    {
        $minLeadDays = max(1, $settings->integer('delivery.min_lead_days', 1));
        $maxAdvanceDays = max($minLeadDays, $settings->integer('delivery.max_advance_days', 30));
        $today = Dates::today();

        return new self(
            $today->addDays($minLeadDays),
            $today->addDays($maxAdvanceDays),
            $minLeadDays,
            $maxAdvanceDays,
        );
    }

    public function isTooSoon(CarbonImmutable $date): bool
    {
        return $date->startOfDay()->lessThan($this->earliest);
    }

    public function isTooFar(CarbonImmutable $date): bool
    {
        return $date->startOfDay()->greaterThan($this->latest);
    }
}
