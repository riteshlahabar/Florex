<?php

declare(strict_types=1);

namespace Florex\Content\Actions;

use Florex\Content\Repositories\SettingsRepository;

/**
 * The settings map, for Blade, the API and any Action that needs a configured
 * value. Reads come from the cache; the setting() helper wraps this.
 */
class GetSettingsAction
{
    public function __construct(private readonly SettingsRepository $settings) {}

    /**
     * @return array<string, string|null>
     */
    public function handle(): array
    {
        return $this->settings->all();
    }
}
