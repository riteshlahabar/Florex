<?php

declare(strict_types=1);

namespace Tests\Feature\Orders;

use Florex\Content\Models\Setting;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Orders\Enums\PaymentMethod;
use Florex\Orders\Models\Order;
use Illuminate\Database\Migrations\Migration;
use Tests\Feature\DomainTestCase;

/**
 * Removing cash on delivery takes its settings away and stops the shipped
 * notice offering it; the owner's own notice and old COD orders are kept.
 */
class RemoveCodSettingsMigrationTest extends DomainTestCase
{
    public function test_it_removes_the_settings_and_leaves_orders_alone(): void
    {
        $order = Order::factory()->create(['payment_method' => PaymentMethod::Cod])->refresh();
        $this->setSettings([
            'checkout.cod_enabled' => '1',
            'orders.cod_approval_minutes' => '45',
            'checkout.prepaid_notice' => 'Pay online, or choose cash on delivery - cash orders are confirmed by FLOREX first.',
        ]);

        $this->migration()->up();

        $settings = app(SettingsRepository::class);
        $this->assertSame(0, Setting::query()->whereIn('key', ['checkout.cod_enabled', 'orders.cod_approval_minutes'])->count());
        $this->assertNull($settings->get('checkout.cod_enabled'));
        $this->assertSame('Online prepaid orders only. Cash on Delivery is not available.', $settings->get('checkout.prepaid_notice'));
        $this->assertSame($order->getAttributes(), $order->fresh()?->getAttributes());
    }

    public function test_the_owners_notice_is_kept_and_it_rolls_back(): void
    {
        $this->setSettings(['checkout.prepaid_notice' => 'Pay by UPI or card.']);

        $this->migration()->up();
        $this->assertSame('Pay by UPI or card.', app(SettingsRepository::class)->get('checkout.prepaid_notice'));

        $this->migration()->down();
        $this->assertSame('1', app(SettingsRepository::class)->get('checkout.cod_enabled'));
    }

    private function migration(): Migration
    {
        return require base_path('app/Modules/Orders/Database/Migrations/2026_12_24_180000_remove_cash_on_delivery_settings.php');
    }
}
