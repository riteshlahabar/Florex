<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Admin\Enums\AdminRole;
use Florex\Admin\Models\AdminUser;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Models\Product;
use Florex\Content\Models\Setting;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Orders\Models\Order;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Shared fixture for the admin panel tests.
 */
abstract class AdminTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setSettings([
            'delivery.min_lead_days' => '1',
            'delivery.max_advance_days' => '30',
            'orders.cancellation_cutoff_hours' => '24',
        ]);
    }

    /**
     * A real sign-in stores the admin's password hash in the session; actingAs() does
     * not. Without this a second admin in one test meets the first one's hash and is
     * signed out by EnsureAdminSessionIsCurrent.
     */
    public function be(Authenticatable $user, $guard = null)
    {
        if ($guard === 'admin') {
            session()->forget('password_hash_admin');
        }

        return parent::be($user, $guard);
    }

    protected function admin(AdminRole $role = AdminRole::Manager): AdminUser
    {
        return AdminUser::factory()->role($role)->create();
    }

    protected function product(string $sku = 'FLO-ROSE-010', string $name = 'Red Roses Bunch'): Product
    {
        return Product::factory()->create([
            'category_id' => Category::factory()->create()->id,
            'name' => $name,
            'sku' => $sku,
        ]);
    }

    /**
     * An order sitting in the confirmation queue - paid, waiting on a human.
     */
    protected function queuedOrder(): Order
    {
        $slot = DeliverySlot::factory()->withCapacity(5)->create();

        return Order::factory()->awaitingConfirmation()->create([
            'delivery_slot_id' => $slot->id,
        ]);
    }

    /**
     * @param  array<string, string>  $values
     */
    protected function setSettings(array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value, 'group' => 'test']);
        }

        app(SettingsRepository::class)->forget();
    }
}
