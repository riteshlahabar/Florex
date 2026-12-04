<?php

declare(strict_types=1);

namespace App\Support\Modules;

use Illuminate\Support\ServiceProvider;
use LogicException;

/**
 * Base provider for every module under app/Modules.
 *
 * One ServiceProvider per module. The base only knows how to find the module's
 * own directory and load what lives inside it; anything module-specific belongs
 * in the module's own provider.
 */
abstract class ModuleServiceProvider extends ServiceProvider
{
    /**
     * Directory name of the module under app/Modules, e.g. 'Catalog'.
     */
    protected string $module;

    public function boot(): void
    {
        $this->loadMigrationsFrom($this->modulePath('Database/Migrations'));
    }

    /**
     * Absolute path inside this module's directory.
     */
    protected function modulePath(string $relative = ''): string
    {
        if (! isset($this->module)) {
            throw new LogicException(static::class.' must declare a $module name.');
        }

        $base = app_path('Modules/'.$this->module);

        return $relative === '' ? $base : $base.'/'.$relative;
    }
}
