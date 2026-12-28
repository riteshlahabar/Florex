<?php

declare(strict_types=1);

namespace Florex\Delivery\Data;

use App\Support\Dates;
use Carbon\CarbonImmutable;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Content\Support\SettingRules;

/**
 * Rule 1: the bookable date range, the delivery weekdays and the notice, all
 * from the settings. The maths is done on the IST calendar - reading "today"
 * from a UTC clock would shift a customer delivery by a day between 00:00 and
 * 05:30 IST.
 *
 * An order placed after the cut-off time counts as placed the next day, so
 * every notice in days starts one day later.
 */
final readonly class DeliveryWindow
{
    /** ISO weekday => setting. */
    public const array WEEKDAY_SETTINGS = [
        1 => 'delivery.day_monday',
        2 => 'delivery.day_tuesday',
        3 => 'delivery.day_wednesday',
        4 => 'delivery.day_thursday',
        5 => 'delivery.day_friday',
        6 => 'delivery.day_saturday',
        7 => 'delivery.day_sunday',
    ];

    /**
     * @param  CarbonImmutable  $countedFrom  the day notice is counted from: today, or tomorrow after the cut-off
     * @param  array<int, int>  $weekdays  ISO weekdays delivered on
     */
    public function __construct(
        public CarbonImmutable $earliest,
        public CarbonImmutable $latest,
        public int $minLeadDays,
        public int $maxAdvanceDays,
        public CarbonImmutable $now,
        public CarbonImmutable $countedFrom,
        public bool $isPastCutoff,
        public array $weekdays,
        public int $noticeHours,
    ) {}

    public static function fromSettings(SettingsRepository $settings): self
    {
        $minLeadDays = max(1, $settings->integer('delivery.min_lead_days', 1));
        $maxAdvanceDays = max($minLeadDays, $settings->integer('delivery.max_advance_days', 30));
        $now = CarbonImmutable::now(Dates::TIMEZONE);
        $today = $now->startOfDay();
        $isPastCutoff = self::isPastCutoff((string) $settings->get('delivery.order_cutoff_time'), $now);
        $countedFrom = $isPastCutoff ? $today->addDay() : $today;

        return new self(
            earliest: $countedFrom->addDays($minLeadDays),
            latest: $today->addDays($maxAdvanceDays),
            minLeadDays: $minLeadDays,
            maxAdvanceDays: $maxAdvanceDays,
            now: $now,
            countedFrom: $countedFrom,
            isPastCutoff: $isPastCutoff,
            weekdays: array_keys(array_filter(
                self::WEEKDAY_SETTINGS,
                fn (string $key): bool => $settings->boolean($key, true),
            )),
            noticeHours: max(0, $settings->integer('delivery.min_notice_hours', 0)),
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

    public function isDeliveryDay(CarbonImmutable $date): bool
    {
        return in_array($date->dayOfWeekIso, $this->weekdays, true);
    }

    /** The first date a product needing this many days can go out. */
    public function earliestAfter(int $days): CarbonImmutable
    {
        return $this->countedFrom->addDays($days);
    }

    /** The first moment the notice in hours allows. */
    public function noticeEndsAt(): CarbonImmutable
    {
        return $this->now->addHours($this->noticeHours);
    }

    /**
     * @param  string  $cutoff  HH:MM, or blank for none
     */
    private static function isPastCutoff(string $cutoff, CarbonImmutable $now): bool
    {
        return preg_match(SettingRules::TIME, $cutoff) === 1 && $now->format('H:i') >= $cutoff;
    }
}
