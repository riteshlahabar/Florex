<?php

declare(strict_types=1);

namespace App\Support\Analytics;

use App\Support\Money;

/**
 * One Google Analytics 4 event, sent by public/js/analytics.js.
 *
 * Never put a name, phone, email, address or user id in one, and never a price
 * unless PriceAccess says this visitor may see it.
 */
final readonly class AnalyticsEvent
{
    private const string FLASH_KEY = 'analytics_events';

    /**
     * @param  array<string, mixed>  $params
     * @param  ?string  $once  send only once for this key: a reloaded page must not count twice
     * @param  bool  $forever  remember the key after the browser is closed, not only in this tab
     */
    public function __construct(
        public string $name,
        public array $params,
        public ?string $once = null,
        public bool $forever = false,
    ) {}

    /**
     * Google wants rupees as a number. For its JSON only: no sum is done on it.
     */
    public static function amount(Money $money): float
    {
        return (float) $money->rupees();
    }

    /**
     * Send it from the next page, for something that ends in a redirect.
     */
    public function flash(): void
    {
        session()->flash(self::FLASH_KEY, [$this->toArray()]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function flashed(): array
    {
        return (array) session(self::FLASH_KEY, []);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'params' => $this->params,
            'once' => $this->once,
            'forever' => $this->forever,
        ];
    }
}
