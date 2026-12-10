<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Delivery\Actions\CheckServiceabilityAction;
use Florex\Delivery\Database\Seeders\IndiaPincodesSeeder;
use Florex\Delivery\Enums\ServiceAreaType;
use Florex\Delivery\Models\IndiaPincode;
use Florex\Delivery\Models\ServiceArea;
use Florex\Delivery\Models\ServicePincode;
use Illuminate\Http\UploadedFile;

/**
 * Rule 2 widened: a city, a state or all of India beside the PIN list, the
 * most specific rule winning - and the admin screen that manages them.
 */
class ServiceAreaAdminTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // A few real rows instead of the 19,300-row directory.
        foreach ([
            ['422001', 'Nashik', 'Maharashtra'],
            ['422101', 'Nashik', 'Maharashtra'],
            ['411001', 'Pune', 'Maharashtra'],
            ['560001', 'Bengaluru Urban', 'Karnataka'],
        ] as [$pin, $district, $state]) {
            IndiaPincode::query()->create(['pincode' => $pin, 'district' => $district, 'state' => $state]);
        }
    }

    /**
     * SERVICE AREAS PAUSED (10-12-2026): only the Nashik PIN list is served, and
     * the Service areas screen is unrouted. Remove this call when switched back on.
     */
    private function paused(): void
    {
        $this->markTestSkipped('Service areas are paused: only the Nashik PIN list is served.');
    }

    public function test_while_paused_an_area_serves_nothing_and_the_pin_list_is_unchanged(): void
    {
        ServicePincode::query()->create(['pincode' => '422001', 'area_name' => 'Nashik City', 'delivery_charge_paise' => 5000, 'is_active' => true]);
        $this->area(ServiceAreaType::City, 'Maharashtra', 'Nashik', 7000);
        $this->area(ServiceAreaType::Country, null, null, 15000);

        $this->assertSame(['Nashik City', 5000], [$this->check('422001')['area_name'], $this->check('422001')['delivery_charge']['paise']]);
        $this->assertFalse($this->check('422101')['is_serviceable']);
        $this->assertFalse($this->check('560001')['is_serviceable']);
        $this->actingAs($this->admin(), 'admin')->get('/admin/delivery/areas')->assertNotFound();
    }

    private function check(string $pin): array
    {
        return app(CheckServiceabilityAction::class)->handle($pin)->toArray();
    }

    private function area(ServiceAreaType $type, ?string $state, ?string $district, ?int $charge, bool $active = true): ServiceArea
    {
        return ServiceArea::query()->create([
            'type' => $type, 'state' => $state, 'district' => $district,
            'delivery_charge_paise' => $charge, 'is_active' => $active,
        ]);
    }

    public function test_the_most_specific_rule_wins(): void
    {
        $this->paused();
        ServicePincode::query()->create(['pincode' => '422001', 'area_name' => 'Nashik City', 'delivery_charge_paise' => 5000, 'is_active' => true]);
        $this->area(ServiceAreaType::City, 'Maharashtra', 'Nashik', 7000);
        $this->area(ServiceAreaType::State, 'Maharashtra', null, 9000);
        $this->area(ServiceAreaType::Country, null, null, 15000);

        $this->assertSame(['Nashik City', 5000], [$this->check('422001')['area_name'], $this->check('422001')['delivery_charge']['paise']]);
        $this->assertSame(['Nashik, Maharashtra', 7000], [$this->check('422101')['area_name'], $this->check('422101')['delivery_charge']['paise']]);
        $this->assertSame(['Pune, Maharashtra', 9000], [$this->check('411001')['area_name'], $this->check('411001')['delivery_charge']['paise']]);
        $this->assertSame(['Bengaluru Urban, Karnataka', 15000], [$this->check('560001')['area_name'], $this->check('560001')['delivery_charge']['paise']]);
    }

    public function test_an_area_that_is_off_or_a_pin_india_post_does_not_know_is_refused(): void
    {
        $this->paused();
        $this->area(ServiceAreaType::City, 'Maharashtra', 'Nashik', 7000, active: false);
        $this->area(ServiceAreaType::Country, null, null, 15000);

        // The city rule is off, so the all-India rule answers instead.
        $this->assertSame(15000, $this->check('422101')['delivery_charge']['paise']);
        // Not in the directory: no city or state to place it in.
        $this->assertFalse($this->check('999999')['is_serviceable']);
    }

    public function test_with_no_areas_only_the_pin_list_is_served(): void
    {
        $this->assertFalse($this->check('422101')['is_serviceable']);
    }

    public function test_an_admin_adds_a_city_a_state_and_all_of_india(): void
    {
        $this->paused();
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')->post('/admin/delivery/areas', ['type' => 'city', 'city' => 'Maharashtra|Nashik', 'delivery_charge_paise' => '6000'])
            ->assertSessionHasNoErrors();
        $this->actingAs($admin, 'admin')->post('/admin/delivery/areas', ['type' => 'state', 'state' => 'Karnataka'])
            ->assertSessionHasNoErrors();
        $this->actingAs($admin, 'admin')->post('/admin/delivery/areas', ['type' => 'country'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('service_areas', ['type' => 'city', 'state' => 'Maharashtra', 'district' => 'Nashik', 'delivery_charge_paise' => 6000]);
        $this->assertDatabaseHas('service_areas', ['type' => 'state', 'state' => 'Karnataka', 'district' => null, 'delivery_charge_paise' => null]);
        $this->assertDatabaseHas('service_areas', ['type' => 'country', 'state' => null, 'district' => null]);
    }

    public function test_an_unknown_place_or_a_duplicate_is_a_field_message(): void
    {
        $this->paused();
        $admin = $this->admin();
        $this->area(ServiceAreaType::State, 'Maharashtra', null, null);

        $this->actingAs($admin, 'admin')->post('/admin/delivery/areas', ['type' => 'city', 'city' => 'Maharashtra|Atlantis'])
            ->assertSessionHasErrors(['city' => 'Choose a city from the list.']);
        $this->actingAs($admin, 'admin')->post('/admin/delivery/areas', ['type' => 'state', 'state' => 'Maharashtra'])
            ->assertSessionHasErrors(['state' => 'That area is already on the list.']);
        $this->actingAs($admin, 'admin')->post('/admin/delivery/areas', ['type' => 'city'])
            ->assertSessionHasErrors(['city' => 'Choose a city.']);

        $this->assertSame(1, ServiceArea::query()->count());
    }

    public function test_the_charge_is_edited_and_the_area_switched_off(): void
    {
        $this->paused();
        $admin = $this->admin();
        $area = $this->area(ServiceAreaType::City, 'Maharashtra', 'Nashik', 7000);

        $this->actingAs($admin, 'admin')->patch("/admin/delivery/areas/{$area->id}", ['delivery_charge_paise' => '8000'])
            ->assertSessionHasNoErrors();
        $this->assertSame(8000, $area->refresh()->delivery_charge_paise?->paise);

        $this->actingAs($admin, 'admin')->post("/admin/delivery/areas/{$area->id}/toggle")
            ->assertSessionHas('status', 'FLOREX no longer delivers to Nashik, Maharashtra.');
        $this->assertFalse($this->check('422101')['is_serviceable']);
    }

    public function test_the_screen_renders_with_the_pickers(): void
    {
        $this->paused();
        $this->actingAs($this->admin(), 'admin')->get('/admin/delivery/areas')
            ->assertOk()
            ->assertSee('Maharashtra|Nashik', false)
            ->assertSee('All over India');
    }

    public function test_a_csv_import_adds_and_updates_areas_and_refuses_an_unknown_city(): void
    {
        $this->paused();
        $this->area(ServiceAreaType::State, 'Karnataka', null, 9000);

        $csv = "Type,State,City,Delivery charge (INR),Status\n"
            ."City,Maharashtra,Nashik,60,Active\n"
            ."State,Karnataka,,95.50,Inactive\n"
            ."All over India,,,150,Active\n";

        $this->actingAs($this->admin(), 'admin')->from('/admin/delivery/areas')
            ->post('/admin/delivery/areas/import', ['file' => UploadedFile::fake()->createWithContent('areas.csv', $csv)])
            ->assertSessionHas('status', 'Imported 3 rows.');

        $this->assertSame(3, ServiceArea::query()->count());
        $karnataka = ServiceArea::query()->where('type', 'state')->sole();
        $this->assertSame(9550, $karnataka->delivery_charge_paise?->paise);
        $this->assertFalse($karnataka->is_active);

        $this->actingAs($this->admin(), 'admin')->from('/admin/delivery/areas')
            ->post('/admin/delivery/areas/import', ['file' => UploadedFile::fake()->createWithContent('bad.csv', "Type,State,City\nCity,Maharashtra,Atlantis\n")])
            ->assertSessionHasErrors('file');
        $this->assertSame(3, ServiceArea::query()->count());
    }

    public function test_the_india_post_directory_loads(): void
    {
        IndiaPincode::query()->delete();

        $this->seed(IndiaPincodesSeeder::class);

        $this->assertSame(19300, IndiaPincode::query()->count());
        $this->assertSame('Nashik', IndiaPincode::query()->find('422001')?->district);
        $this->assertSame('Maharashtra', IndiaPincode::query()->find('422001')?->state);
    }
}
