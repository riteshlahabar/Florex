<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Admin\Enums\AdminRole;
use Florex\Content\Models\Setting;
use Florex\Delivery\Enums\ServiceAreaType;
use Florex\Delivery\Http\Controllers\Admin\ServiceAreaController;
use Florex\Delivery\Http\Livewire\Admin\ServiceAreasTable;
use Florex\Delivery\Models\IndiaPincode;
use Florex\Delivery\Models\ServiceArea;
use Florex\Delivery\Models\ServicePincode;
use Florex\Offers\Models\Coupon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;

/**
 * Money is typed and shown in rupees and stored as exact paise; sheets keep
 * their unit, say it in the heading and still take the old headings.
 */
class DeliveryChargeInRupeesTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs($this->admin(AdminRole::SuperAdmin), 'admin');
    }

    public function test_a_pin_code_charge_is_shown_and_saved_unchanged_in_rupees(): void
    {
        $pin = ServicePincode::factory()->create(['pincode' => '422001', 'delivery_charge_paise' => 1995]);
        $save = fn (string $charge) => $this->patch(route('admin.delivery.pincodes.update', $pin),
            ['pincode' => '422001', 'area_name' => 'College Road', 'delivery_charge' => $charge]);

        $this->get(route('admin.delivery.pincodes.edit', $pin))->assertOk()
            ->assertSee('value="19.95"', false)->assertDontSee('in paise');

        foreach (['19.95' => 1995, '0' => 0, '75' => 7500, '8.2' => 820] as $typed => $paise) {
            $save((string) $typed)->assertSessionHasNoErrors();
            $this->assertSame($paise, $pin->refresh()->delivery_charge_paise?->paise);
        }

        foreach (['-5', '19.955', '1e3', 'free'] as $wrong) {
            $save($wrong)->assertSessionHasErrors(['delivery_charge' => 'Enter the charge in rupees, such as 49 or 49.50.']);
        }

        $this->assertSame(820, $pin->refresh()->delivery_charge_paise?->paise);
    }

    /**
     * The screen is paused and unrouted, so its routes exist in this test only.
     */
    public function test_the_delivery_areas_forms_keep_to_themselves_and_use_rupees(): void
    {
        Route::middleware(['web', 'auth:admin'])->prefix('test/areas')->name('admin.delivery.areas')->group(function (): void {
            Route::get('/', [ServiceAreaController::class, 'index']);
            Route::post('/', [ServiceAreaController::class, 'store'])->name('.store');
            Route::post('import', fn () => null)->name('.import');
            Route::patch('{area}', [ServiceAreaController::class, 'update'])->name('.update');
            Route::post('{area}/toggle', [ServiceAreaController::class, 'toggle'])->name('.toggle');
        });
        Route::getRoutes()->refreshNameLookups();
        Livewire::component('admin.delivery.service-areas-table', ServiceAreasTable::class);

        IndiaPincode::query()->create(['pincode' => '422001', 'district' => 'Nashik', 'state' => 'Maharashtra']);
        $area = ServiceArea::query()->create(['type' => ServiceAreaType::State, 'state' => 'Maharashtra', 'delivery_charge_paise' => 9050, 'is_active' => true]);

        $this->get('/test/areas')->assertOk()->assertSee('value="90.50"', false)->assertDontSee('in paise');

        // A wrong charge on the row stays on the row.
        $page = $this->from('/test/areas')->followingRedirects()
            ->patch("/test/areas/{$area->id}", ['_form' => "area-{$area->id}", 'delivery_charge' => '12.345'])->assertOk();
        $this->assertSame(1, substr_count((string) $page->getContent(), 'value="12.345"'));
        // Once in the page's own notice, once under the row; not in the add form.
        $this->assertSame(2, substr_count((string) $page->getContent(), 'Enter the charge in rupees'));
        $this->assertSame(9050, $area->refresh()->delivery_charge_paise?->paise);

        $this->followRedirects = false;
        $this->patch("/test/areas/{$area->id}", ['delivery_charge' => '19.95'])->assertSessionHasNoErrors();
        $this->assertSame(1995, $area->refresh()->delivery_charge_paise?->paise);

        $this->post('/test/areas', ['type' => 'city', 'city' => 'Maharashtra|Nashik', 'delivery_charge' => '60'])->assertSessionHasNoErrors();
        $this->assertSame(6000, ServiceArea::query()->where('type', 'city')->sole()->delivery_charge_paise?->paise);
    }

    public function test_sheets_read_the_new_headings_and_the_old_ones_alike(): void
    {
        Setting::query()->updateOrCreate(['key' => 'orders.minimum_paise'], ['group' => 'catalog', 'type' => 'integer', 'value' => '0']);

        foreach (['Value' => '150', 'Value (percent or INR)' => '160.50'] as $heading => $value) {
            $this->import('admin.offers.coupons.import', "Code,Type,{$heading}\nFLAT,Fixed,{$value}\n");
            $this->assertSame((int) str_replace('.', '', $value.($value === '150' ? '00' : '')), Coupon::query()->sole()->value);
        }

        foreach (['Value' => '49900', 'Value (money in paise)' => '50050'] as $heading => $value) {
            $this->import('admin.content.settings.import', "Key,{$heading}\norders.minimum_paise,{$value}\n");
            $this->assertSame($value, (string) Setting::query()->where('key', 'orders.minimum_paise')->sole()->value);
        }
    }

    private function import(string $route, string $csv): void
    {
        $this->post(route($route), ['file' => UploadedFile::fake()->createWithContent('rows.csv', $csv)])->assertSessionHasNoErrors();
    }
}
