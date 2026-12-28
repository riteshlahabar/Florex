<?php

declare(strict_types=1);

namespace Florex\Catalog\Support;

use Florex\Customers\Models\User;
use Illuminate\Support\Str;

/**
 * How a customer is named beside their own words: first name and last initial.
 * Never the full name, phone or email - a product page is public.
 */
final class PublicAuthor
{
    private const string UNNAMED = 'FLOREX customer';

    public static function name(?User $user): string
    {
        if ($user?->name === User::DELETED_NAME) {
            return User::DELETED_NAME;
        }

        $parts = preg_split('/\s+/', trim((string) $user?->name)) ?: [];
        $first = $parts[0] ?? '';

        if ($first === '') {
            return self::UNNAMED;
        }

        $surname = count($parts) > 1 ? ' '.Str::upper(Str::substr((string) end($parts), 0, 1)).'.' : '';

        return $first.$surname;
    }

    private function __construct() {}
}
