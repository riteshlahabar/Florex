<?php

declare(strict_types=1);

namespace Florex\Content\Support;

use App\Support\Rules\PublicImagePath;
use Florex\Content\Enums\SettingType;

/**
 * What a setting's value must look like, by its declared type. Shared by the
 * settings form and the settings import, so the two cannot disagree.
 */
final class SettingRules
{
    /**
     * @return array<int, mixed>
     */
    public static function for(SettingType $type): array
    {
        return match ($type) {
            SettingType::String => ['nullable', 'string', 'max:255'],
            SettingType::Text => ['nullable', 'string', 'max:10000'],
            SettingType::Boolean => ['nullable', 'boolean'],
            SettingType::Integer => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            SettingType::Image => ['nullable', new PublicImagePath],
            SettingType::Json => ['nullable', 'json'],
        };
    }

    /**
     * A submitted value as it is stored: booleans as '1'/'0', blanks as null.
     */
    public static function normalise(SettingType $type, mixed $value): ?string
    {
        if ($type === SettingType::Boolean) {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN) ? '1' : '0';
        }

        $value = is_string($value) ? trim($value) : $value;

        return $value === null || $value === '' ? null : (string) $value;
    }
}
