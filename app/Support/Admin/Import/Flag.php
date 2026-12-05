<?php

declare(strict_types=1);

namespace App\Support\Admin\Import;

/**
 * A yes/no cell, as the exports write them and as people type them.
 *
 * Exports say "Live", "Active", "Shown", "Yes" - so an exported file must
 * import back without anyone retyping a column as 1s and 0s. An empty cell
 * means "leave it as it is" for an existing row and the default for a new one.
 */
final class Flag
{
    /** @var array<int, string> */
    public const TRUE = ['yes', 'y', '1', 'true', 'live', 'active', 'on', 'shown', 'published', 'featured'];

    /** @var array<int, string> */
    public const FALSE = ['no', 'n', '0', 'false', 'switched off', 'inactive', 'off', 'hidden', 'draft', 'plain', 'not featured'];

    /**
     * The validation rule for a flag column.
     *
     * @return array<int, string>
     */
    public static function rule(): array
    {
        return ['nullable', 'string', function (string $attribute, mixed $value, \Closure $fail): void {
            if (self::parse($value) === null) {
                $fail('Write Yes or No in the '.str_replace('_', ' ', $attribute).' column.');
            }
        }];
    }

    public static function parse(mixed $value): ?bool
    {
        $word = strtolower(trim((string) $value));

        return match (true) {
            in_array($word, self::TRUE, true) => true,
            in_array($word, self::FALSE, true) => false,
            default => null,
        };
    }
}
