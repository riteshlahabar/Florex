<?php

declare(strict_types=1);

namespace Florex\Content\Support;

use Florex\Content\Models\Setting;
use Illuminate\Database\Eloquent\Builder;

/**
 * Which settings the admin can reach. A setting kept out has no field on any
 * screen, no row in the settings sheet and is refused by the import; its value
 * and default still work, because the code that reads it is unchanged.
 */
final class SettingVisibility
{
    /**
     * Groups kept out whole: no sidebar item, and their URLs match no route.
     *
     * `contact` keeps only what Company profile does not show: the contact
     * page's delivery-area line and the contact form's topics.
     *
     * @var array<int, string>
     */
    public const array HIDDEN = [
        'cart',
        'checkout',
        'contact',
        'errors',
        'otp',
        'reviews',
        'shop',
    ];

    /**
     * Groups that show only the settings named here; the rest of the group
     * stays hidden.
     *
     * @var array<string, array<int, string>>
     */
    public const array PARTLY_SHOWN = [
        'delivery' => [
            'delivery.min_lead_days',
            'delivery.max_advance_days',
            'delivery.order_cutoff_time',
            'delivery.min_notice_hours',
            'delivery.day_monday',
            'delivery.day_tuesday',
            'delivery.day_wednesday',
            'delivery.day_thursday',
            'delivery.day_friday',
            'delivery.day_saturday',
            'delivery.day_sunday',
            'delivery.default_charge_paise',
            'delivery.free_delivery_threshold_paise',
        ],
        'notifications' => [
            'notifications.admin_alert_emails',
        ],
        'orders' => [
            'orders.payment_window_minutes',
            'orders.minimum_order_paise',
            'orders.cancellation_cutoff_hours',
        ],
        'seo' => [
            'seo.default_title',
            'seo.default_description',
            'seo.share_image',
        ],
    ];

    /**
     * Limits a settings query to what the admin can reach.
     *
     * @param  Builder<Setting>  $query
     * @return Builder<Setting>
     */
    public static function limit(Builder $query): Builder
    {
        return $query->where(fn (Builder $visible): Builder => $visible
            ->whereNotIn('group', [...self::HIDDEN, ...array_keys(self::PARTLY_SHOWN)])
            ->orWhereIn('key', array_merge(...array_values(self::PARTLY_SHOWN))));
    }

    /**
     * A route requirement matching any group name but a hidden one, so a
     * hidden group's URL is a plain 404.
     */
    public static function groupPattern(): string
    {
        return '(?!(?:'.implode('|', self::HIDDEN).')$)[a-z_]+';
    }

    private function __construct() {}
}
