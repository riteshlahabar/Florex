<?php

declare(strict_types=1);

namespace Florex\Delivery\Enums;

/**
 * Which delivery dates a product's own list of dates allows.
 */
enum DateRule: string
{
    case Any = 'any';
    case Only = 'only';
    case Except = 'except';

    public function label(): string
    {
        return match ($this) {
            self::Any => 'Any delivery date',
            self::Only => 'Only on these dates',
            self::Except => 'Not on these dates',
        };
    }

    /**
     * For a select: key => label.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_combine(
            array_column(self::cases(), 'value'),
            array_map(fn (self $rule): string => $rule->label(), self::cases()),
        );
    }

    /** A key or a label as typed in a sheet, any case; null when unknown. */
    public static function parse(string $typed): ?self
    {
        $typed = mb_strtolower(trim($typed));

        foreach (self::cases() as $rule) {
            if (in_array($typed, [$rule->value, mb_strtolower($rule->label())], true)) {
                return $rule;
            }
        }

        return null;
    }
}
