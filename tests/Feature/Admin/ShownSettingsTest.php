<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Support\Dates;
use Florex\Admin\Enums\AdminRole;
use Florex\Cart\Actions\CalculateCartTotalsAction;
use Florex\Cart\Models\Cart;
use Florex\Cart\Models\CartItem;
use Florex\Catalog\Models\ProductVariant;
use Florex\Content\Database\Seeders\ContentSettingsSeeder;
use Florex\Content\Models\Setting;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Content\Support\SettingVisibility;
use Florex\Delivery\Actions\CheckServiceabilityAction;
use Florex\Delivery\Data\DeliveryWindow;
use Florex\Delivery\Models\ServicePincode;
use Florex\Notifications\Actions\SendAdminAlertAction;
use Florex\Notifications\Database\Seeders\NotificationSettingsSeeder;
use Florex\Notifications\Database\Seeders\NotificationTemplateSeeder;
use Florex\Notifications\Enums\NotificationEvent;
use Florex\Notifications\Models\NotificationLog;
use Florex\Orders\Models\Order;
use Florex\Orders\Support\CustomerCancellationRule;
use Florex\Orders\Support\PaymentWindow;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;

/**
 * The booking, order, search engine and staff alert settings the admin edits:
 * each one is saved from its screen and changes what the shop does, and the
 * rest of its group stays hidden.
 */
class ShownSettingsTest extends AdminTestCase
{
    private const array DELIVERY = [
        'delivery__min_lead_days' => '3', 'delivery__max_advance_days' => '10',
        'delivery__default_charge_paise' => '75.50', 'delivery__free_delivery_threshold_paise' => '999',
    ];

    private const array ORDERS = [
        'orders__payment_window_minutes' => '45', 'orders__minimum_order_paise' => '250', 'orders__cancellation_cutoff_hours' => '48',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        // The shared fixture files its rows under a group of its own.
        Setting::query()->where('group', 'test')->delete();
        $this->seed([ContentSettingsSeeder::class, NotificationSettingsSeeder::class]);
        $this->actingAs($this->admin(AdminRole::SuperAdmin), 'admin');
    }

    public function test_each_screen_shows_its_named_settings_and_nothing_else(): void
    {
        foreach (SettingVisibility::PARTLY_SHOWN as $group => $shown) {
            $html = (string) $this->get(route('admin.content.settings.edit', $group))->assertOk()->getContent();
            // A picture is a file field, under its own name.
            $shown = array_values(array_diff($shown, ['seo.share_image']));
            preg_match_all('/name="settings\[([^\]]+)\]"/', $html, $fields);

            // A switch has two fields: a hidden "off" and the box itself.
            $this->assertSame($shown, array_map(fn (string $field): string => str_replace('__', '.', $field), array_values(array_unique($fields[1]))), $group);
        }
    }

    public function test_the_delivery_settings_change_the_dates_and_the_charge(): void
    {
        $this->save('delivery', self::DELIVERY)->assertSessionHasNoErrors();

        $window = DeliveryWindow::fromSettings(app(SettingsRepository::class));
        $this->assertTrue($window->earliest->equalTo(Dates::today()->addDays(3)));
        $this->assertTrue($window->latest->equalTo(Dates::today()->addDays(10)));

        ServicePincode::factory()->create(['pincode' => '422001', 'delivery_charge_paise' => null]);
        $this->assertSame(7550, app(CheckServiceabilityAction::class)->handle('422001')->deliveryCharge?->paise);

        $this->assertSame(99900, app(CalculateCartTotalsAction::class)->handle($this->cart(), '422001')->freeDeliveryThreshold?->paise);
        $this->assertSame(0, app(CalculateCartTotalsAction::class)->handle($this->cart(99900), '422001')->deliveryCharge?->paise);
    }

    public function test_the_order_settings_change_payment_time_minimum_and_cancelling(): void
    {
        $order = Order::factory()->confirmed()->create(['delivery_date' => Dates::today()->addDays(2)->toDateString()]);
        $rule = app(CustomerCancellationRule::class);
        $this->assertTrue($rule->allows($order));

        $this->save('orders', self::ORDERS)->assertSessionHasNoErrors();

        $this->assertSame(45, app(PaymentWindow::class)->minutes());
        $this->assertSame(25000, app(CalculateCartTotalsAction::class)->handle($this->cart())->minimumOrder?->paise);
        $this->assertFalse($rule->allows($order));
    }

    public function test_the_search_engine_settings_are_the_home_pages_title_and_description(): void
    {
        $this->save('seo', ['seo__default_title' => 'Nashik flowers', 'seo__default_description' => 'Fresh from the market.'])->assertSessionHasNoErrors();

        $this->get(route('home'))->assertOk()
            ->assertSee('<title>Nashik flowers</title>', false)
            ->assertSee('<meta name="description" content="Fresh from the market.">', false);
    }

    public function test_staff_alert_addresses_are_saved_and_receive_the_alert(): void
    {
        $this->seed(NotificationTemplateSeeder::class);
        $this->assertSame('', (string) Setting::query()->where('key', SendAdminAlertAction::RECIPIENTS_SETTING)->value('value'));

        $this->save('notifications', ['notifications__admin_alert_emails' => ' ops@florex.test, owner@florex.test '])->assertSessionHasNoErrors();

        $this->assertSame(2, app(SendAdminAlertAction::class)->handle(NotificationEvent::AdminReviewPending, reference: 'review-1'));
        $this->assertSame(2, NotificationLog::query()->count());

        // Blank is allowed: it sends no alerts.
        $this->save('notifications', ['notifications__admin_alert_emails' => ''])->assertSessionHasNoErrors();
        $this->assertSame(0, app(SendAdminAlertAction::class)->handle(NotificationEvent::AdminReviewPending, reference: 'review-2'));
    }

    public function test_a_wrong_alert_address_is_refused_and_named(): void
    {
        $error = fn (string $typed): string => (string) $this->save('notifications', ['notifications__admin_alert_emails' => $typed])
            ->assertSessionHasErrors('settings.notifications__admin_alert_emails')
            ->baseResponse->getSession()?->get('errors')->first();

        $this->assertStringContainsString('"not-an-email" is not a valid email address', $error('ops@florex.test, not-an-email'));
        $this->assertStringContainsString('"a@florex.test;b@florex.test"', $error('a@florex.test;b@florex.test'));
        $this->assertStringContainsString('separated by single commas', $error('ops@florex.test,'));
        $this->assertSame('', (string) Setting::query()->where('key', SendAdminAlertAction::RECIPIENTS_SETTING)->value('value'));
    }

    public function test_wrong_and_blank_numbers_are_refused_with_the_field_named(): void
    {
        $this->save('delivery', ['delivery__min_lead_days' => '0', 'delivery__max_advance_days' => '9999', 'delivery__default_charge_paise' => ''])
            ->assertSessionHasErrors([
                'settings.delivery__min_lead_days' => 'Enter a whole number from 1 to 365.',
                'settings.delivery__max_advance_days' => 'Enter a whole number from 1 to 365.',
                'settings.delivery__default_charge_paise' => 'Default delivery charge (₹) is required.',
            ])->assertSessionDoesntHaveErrors('settings.delivery__free_delivery_threshold_paise');

        $this->save('orders', ['orders__payment_window_minutes' => '0', 'orders__cancellation_cutoff_hours' => ''])
            ->assertSessionHasErrors(['settings.orders__payment_window_minutes', 'settings.orders__cancellation_cutoff_hours']);

        $this->assertSame('1', Setting::query()->where('key', 'delivery.min_lead_days')->value('value'));
    }

    public function test_a_hidden_setting_of_a_shown_group_cannot_be_changed(): void
    {
        $hidden = ['delivery.badge_text' => 'delivery', 'delivery.near_full_percent' => 'delivery', 'orders.max_open_per_customer' => 'orders', 'notifications.reminder_hour' => 'notifications'];
        $before = Setting::query()->whereIn('key', array_keys($hidden))->pluck('value', 'key')->all();

        $this->save('delivery', [...self::DELIVERY, 'delivery__badge_text' => 'x', 'delivery__near_full_percent' => '1']);
        $this->save('orders', [...self::ORDERS, 'orders__max_open_per_customer' => '99']);
        $this->save('notifications', ['notifications__reminder_hour' => '3']);

        foreach (array_keys($hidden) as $key) {
            $csv = "Key,Value (money in paise)\n{$key},7\n";
            $this->post(route('admin.content.settings.import'), ['file' => UploadedFile::fake()->createWithContent('settings.csv', $csv)])
                ->assertSessionHasErrors('file');
        }

        $this->assertCount(4, $before);
        $this->assertEquals($before, Setting::query()->whereIn('key', array_keys($hidden))->pluck('value', 'key')->all());
    }

    public function test_only_a_role_with_the_settings_ability_reaches_them(): void
    {
        foreach ([AdminRole::Manager, AdminRole::Operations, AdminRole::ContentEditor] as $role) {
            $this->actingAs($this->admin($role), 'admin');

            foreach (array_keys(SettingVisibility::PARTLY_SHOWN) as $group) {
                $this->get(route('admin.content.settings.edit', $group))->assertForbidden();
                $this->save($group, ['notifications__admin_alert_emails' => 'thief@example.com'])->assertForbidden();
            }
        }
    }

    /**
     * @param  array<string, string>  $values
     */
    private function save(string $group, array $values): TestResponse
    {
        return $this->patch(route('admin.content.settings.update', $group), ['settings' => $values]);
    }

    private function cart(int $paise = 10000): Cart
    {
        $cart = Cart::factory()->create();
        $variant = ProductVariant::factory()->create(['price_paise' => $paise]);
        CartItem::factory()->for($cart)->create(['product_variant_id' => $variant->id, 'quantity' => 1, 'unit_price_paise' => $paise]);

        return $cart;
    }
}
