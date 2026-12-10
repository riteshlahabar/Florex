<?php

declare(strict_types=1);

namespace Florex\Delivery\Enums;

/**
 * How wide a service area is. The most specific match wins: a PIN on the PIN
 * list first, then a city, then a state, then all of India.
 */
enum ServiceAreaType: string
{
    case City = 'city';
    case State = 'state';
    case Country = 'country';

    public function label(): string
    {
        return match ($this) {
            self::City => 'City',
            self::State => 'State',
            self::Country => 'All over India',
        };
    }
}
