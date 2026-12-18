<?php

declare(strict_types=1);

namespace Florex\Content\Support;

use App\Support\Money;
use Florex\Content\Enums\SettingType;
use Florex\Content\Models\Setting;

/**
 * A setting's value as the admin reads it in the list: On/Off, rupees, the
 * name of a choice, a plain list. Exports keep the stored value
 * (Setting::displayValue()), because an import reads it back.
 */
final class SettingDisplay
{
    public static function value(Setting $setting): string
    {
        $value = $setting->displayValue();

        if ($value === '') {
            return 'Not set';
        }

        return match ($setting->type) {
            SettingType::Password => ucfirst($value),
            SettingType::Boolean => filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 'On' : 'Off',
            SettingType::Select => SettingOptions::for($setting->key)[$value] ?? $value,
            SettingType::Json => self::list($value),
            SettingType::Integer => SettingRules::isMoney($setting->type, $setting->key) && is_numeric($value)
                ? Money::fromPaise((int) $value)->format()
                : $value,
            default => $value,
        };
    }

    private static function list(string $json): string
    {
        $items = json_decode($json, true);

        if (! is_array($items) || array_filter($items, 'is_array') !== []) {
            return $json;
        }

        return implode(', ', array_map('strval', $items));
    }

    private function __construct() {}
}
