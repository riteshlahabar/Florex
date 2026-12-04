<?php

declare(strict_types=1);

use Florex\Content\Repositories\SettingsRepository;

if (! function_exists('setting')) {
    /**
     * Read an admin-editable setting. Blade and Actions use this rather than
     * querying the settings table, so every read goes through the cache.
     */
    function setting(string $key, ?string $default = null): ?string
    {
        return app(SettingsRepository::class)->get($key, $default);
    }
}
