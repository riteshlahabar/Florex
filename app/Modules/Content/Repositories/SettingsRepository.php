<?php

declare(strict_types=1);

namespace Florex\Content\Repositories;

use Florex\Content\Models\Setting;
use Illuminate\Support\Facades\Cache;

/**
 * Every storefront string is a row in this table, so an uncached page render
 * becomes hundreds of queries. The whole map is cached under one key and
 * invalidated when a setting is saved - never with a blanket cache clear.
 */
class SettingsRepository
{
    public const CACHE_KEY = 'settings.all';

    /**
     * The full key/value map.
     *
     * @return array<string, string|null>
     */
    public function all(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function (): array {
            return Setting::query()->pluck('value', 'key')->all();
        });
    }

    public function get(string $key, ?string $default = null): ?string
    {
        return $this->all()[$key] ?? $default;
    }

    public function integer(string $key, int $default = 0): int
    {
        $value = $this->get($key);

        return is_numeric($value) ? (int) $value : $default;
    }

    public function boolean(string $key, bool $default = false): bool
    {
        $value = $this->get($key);

        if ($value === null) {
            return $default;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Decoded JSON setting, for example the shop sort options.
     *
     * @return array<mixed>
     */
    public function json(string $key): array
    {
        $decoded = json_decode((string) $this->get($key), true);

        return is_array($decoded) ? $decoded : [];
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
