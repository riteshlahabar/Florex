<?php

declare(strict_types=1);

namespace Florex\Content\Database\Seeders;

use Florex\Content\Enums\MenuLocation;
use Florex\Content\Models\Menu;
use Illuminate\Database\Seeder;

/**
 * Replaces the prototype hardcoded navigation and its three footer columns.
 *
 * The prototype PROJECT PAGES mega-menu is deliberately not carried over - it
 * was prototype navigation scaffolding, not a customer menu (D12).
 */
class ContentMenusSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->menus() as $location => [$name, $items]) {
            $menu = Menu::query()->updateOrCreate(
                ['location' => $location],
                ['name' => $name],
            );

            foreach ($items as $index => [$label, $url]) {
                $menu->items()->updateOrCreate(
                    ['label' => $label],
                    ['url' => $url, 'sort_order' => $index, 'is_active' => true],
                );
            }
        }
    }

    /**
     * @return array<string, array{0: string, 1: array<int, array{0: string, 1: string}>}>
     */
    private function menus(): array
    {
        return [
            MenuLocation::Header->value => ['Header navigation', [
                ['Home', '/'],
                ['Shop Flowers', '/shop'],
                ['Categories', '/categories'],
                ['Offers', '/offers'],
                ['About FLOREX', '/about'],
                ['Contact', '/contact'],
            ]],
            MenuLocation::FooterAccount->value => ['My Account', [
                ['My Profile', '/account/profile'],
                ['My Orders', '/account/orders'],
                ['My Wishlist', '/account/wishlist'],
                ['Shopping Cart', '/cart'],
            ]],
            MenuLocation::FooterExplore->value => ['Explore', [
                ['Home', '/'],
                ['Shop Flowers', '/shop'],
                ['Categories', '/categories'],
                ['Offers', '/offers'],
            ]],
            MenuLocation::FooterService->value => ['Customer Service', [
                ['FAQs', '/faq'],
                ['Delivery Information', '/delivery'],
                ['Policies', '/policies'],
                ['Contact Us', '/contact'],
            ]],
        ];
    }
}
