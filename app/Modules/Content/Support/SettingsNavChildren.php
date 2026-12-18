<?php

declare(strict_types=1);

namespace Florex\Content\Support;

use Florex\Admin\Contracts\NavChildren;
use Florex\Admin\Data\NavItem;
use Florex\Content\Repositories\Admin\SettingsAdminRepository;

/**
 * The Settings sub-menu: one item per settings group the admin can reach (the
 * hidden groups are already left out by the repository), then the sheet for
 * import and export.
 */
final readonly class SettingsNavChildren implements NavChildren
{
    public function __construct(private SettingsAdminRepository $settings) {}

    public function children(): array
    {
        $current = request()->route('group');
        $items = [];

        foreach ($this->settings->groups() as $group => $label) {
            $items[] = new NavItem(
                label: $label,
                url: route('admin.content.settings.edit', $group),
                isActive: request()->routeIs('admin.content.settings.edit', 'admin.content.settings.update') && $current === $group,
            );
        }

        $items[] = new NavItem(
            label: 'Import and export',
            url: route('admin.content.settings.sheet'),
            isActive: request()->routeIs('admin.content.settings.sheet'),
        );

        return $items;
    }
}
