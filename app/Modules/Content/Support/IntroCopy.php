<?php

declare(strict_types=1);

namespace Florex\Content\Support;

use Florex\Content\Enums\SettingType;

/**
 * The introductory screens a new customer sees when the mobile app first opens,
 * as settings: switched on or off, and up to three screens of a heading, a text
 * and a picture. A screen with no heading is left out of the app.
 */
final class IntroCopy
{
    public const string GROUP = 'app';

    public const string ENABLED = 'app.intro_enabled';

    /** @var array<int, string> */
    public const array IMAGE_KEYS = ['app.intro_1_image', 'app.intro_2_image', 'app.intro_3_image'];

    /**
     * What a new shop starts with: heading, text, picture.
     *
     * @var array<int, array{0: string, 1: string, 2: string}>
     */
    private const array SCREENS = [
        1 => ['Welcome to FLOREX', 'Fresh flowers, bouquets and garlands in one place.', 'images/florex/mixed-celebration-bouquet.webp'],
        2 => ['Create your account', 'Sign up with your mobile number. Prices are shown once FLOREX has approved your account.', 'images/florex/pink-rose-bouquet.webp'],
        3 => ['Book your delivery', 'Choose a delivery date and time slot, pay online, and follow your order in the app.', 'images/florex/vase-flower-arrangement.webp'],
    ];

    /**
     * @return array<int, array{0: string, 1: string, 2: string, 3: SettingType}> key, value, group, type
     */
    public static function rows(): array
    {
        $rows = [[self::ENABLED, '1', self::GROUP, SettingType::Boolean]];

        foreach (self::SCREENS as $number => [$title, $text, $image]) {
            $rows[] = ["app.intro_{$number}_title", $title, self::GROUP, SettingType::String];
            $rows[] = ["app.intro_{$number}_text", $text, self::GROUP, SettingType::Text];
            $rows[] = ["app.intro_{$number}_image", $image, self::GROUP, SettingType::Image];
        }

        return $rows;
    }

    private function __construct() {}
}
