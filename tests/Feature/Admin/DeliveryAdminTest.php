<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Admin\Enums\AdminRole;
use Florex\Delivery\Actions\AvailableDatesAction;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Delivery\Models\ServicePincode;
use Florex\Delivery\Repositories\PincodeRepository;
use Florex\Delivery\Repositories\SlotRepository;

/**
 * Serviceable PIN codes and slot capacity - rules 2 and 4's configuration.
 *
 * Both repositories cache their public list, so the test that matters here is
 * not "did the row change" but **"does the storefront see the change"**. An
 * admin adding a PIN that the serviceable list keeps hiding is the failure this
 * screen exists to avoid, and nothing would error.
 */
class DeliveryAdminTest extends AdminTestCase
{
    public function test_a_pincode_can_be_added_and_the_cached_list_sees_it_at_once(): void
    {
        $pincodes = app(PincodeRepository::class);

        // Warm the cache FIRST, so a missing invalidation actually bites. A
        // test that adds before reading would pass with no invalidation at all.
        $this->assertCount(0, $pincodes->active());

        $this->actingAs($this->admin(), 'admin')
            ->post('/admin/delivery/pincodes', [
                'pincode' => '422005',
                'area_name' => 'Gangapur Road',
                'delivery_charge_paise' => 7500,
                'is_active' => '1',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('service_pincodes', [
            'pincode' => '422005',
            'area_name' => 'Gangapur Road',
            'delivery_charge_paise' => 7500,
            'is_active' => true,
        ]);

        // The read that the storefront's PIN hint actually performs.
        $this->assertCount(1, $pincodes->active());
        $this->assertSame('422005', $pincodes->active()->first()?->pincode);
    }

    public function test_deactivating_a_pincode_removes_it_from_the_cached_list(): void
    {
        $pincode = ServicePincode::factory()->create(['pincode' => '422001']);
        $pincodes = app(PincodeRepository::class);

        $this->assertCount(1, $pincodes->active());

        $this->actingAs($this->admin(), 'admin')
            ->post("/admin/delivery/pincodes/{$pincode->id}/toggle")
            ->assertRedirect();

        $this->assertSame(false, $pincode->fresh()?->is_active);
        $this->assertCount(0, $pincodes->active());
    }

    public function test_the_toggle_reports_what_it_actually_did(): void
    {
        $pincode = ServicePincode::factory()->create(['pincode' => '422001']);

        // The Action refreshes the model, so a status message that read the
        // flag after saving would announce the opposite of what happened.
        $this->actingAs($this->admin(), 'admin')
            ->post("/admin/delivery/pincodes/{$pincode->id}/toggle")
            ->assertSessionHas('status', 'FLOREX no longer delivers to 422001.');

        $this->actingAs($this->admin(), 'admin')
            ->post("/admin/delivery/pincodes/{$pincode->id}/toggle")
            ->assertSessionHas('status', 'FLOREX now delivers to 422001.');
    }

    public function test_a_duplicate_pincode_is_refused(): void
    {
        ServicePincode::factory()->create(['pincode' => '422001']);

        // Two rows for one PIN would make "is this serviceable" depend on
        // which row was read.
        $this->actingAs($this->admin(), 'admin')
            ->post('/admin/delivery/pincodes', [
                'pincode' => '422001',
                'area_name' => 'Duplicate',
            ])
            ->assertSessionHasErrors('pincode');

        $this->assertSame(1, ServicePincode::query()->count());
    }

    public function test_a_delivery_charge_submitted_as_a_string_is_accepted(): void
    {
        // An HTML form always submits strings. `MoneyCast` refuses one, and the
        // `integer` validation rule accepts "7500" without converting it - so
        // validation passed and the cast threw, making every charge entered
        // through the form a 500. The earlier add-a-PIN test passed an int,
        // which is exactly why it did not catch this.
        $this->actingAs($this->admin(), 'admin')
            ->post('/admin/delivery/pincodes', [
                'pincode' => '422012',
                'area_name' => 'Indira Nagar',
                'delivery_charge_paise' => '7500',
                'is_active' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(
            7500,
            ServicePincode::query()->where('pincode', '422012')->sole()->delivery_charge_paise->paise,
        );
    }

    public function test_an_empty_delivery_charge_means_the_default_not_free(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->post('/admin/delivery/pincodes', [
                'pincode' => '422010',
                'area_name' => 'Satpur',
                'delivery_charge_paise' => '',
            ])
            ->assertRedirect();

        // Null falls back to the settings default; 0 would mean free delivery.
        $this->assertNull(ServicePincode::query()->where('pincode', '422010')->sole()->delivery_charge_paise);
    }

    public function test_an_edit_that_omits_the_toggle_leaves_it_alone(): void
    {
        $pincode = ServicePincode::factory()->create(['pincode' => '422001']);

        // An unchecked checkbox submits nothing. Spreading the validated array
        // would read that absence as false and silently stop delivery to an
        // area on an unrelated edit - the bug the storefront address form
        // shipped with.
        $this->actingAs($this->admin(), 'admin')
            ->patch("/admin/delivery/pincodes/{$pincode->id}", [
                'pincode' => '422001',
                'area_name' => 'College Road, renamed',
            ])
            ->assertRedirect();

        $fresh = $pincode->fresh();

        $this->assertSame('College Road, renamed', $fresh?->area_name);
        $this->assertSame(true, $fresh?->is_active);
    }

    public function test_an_area_can_be_renamed_through_the_form_on_the_page(): void
    {
        $pincode = ServicePincode::factory()->create([
            'pincode' => '422001',
            'area_name' => 'Collage Road',
            'delivery_charge_paise' => 5000,
        ]);
        $admin = $this->admin();

        // Read the page first and assert the form is actually there. The route,
        // its controller and its Form Request all existed before any view
        // pointed at them, with a test that patched the route directly - so an
        // admin could add a PIN and toggle it but never fix a typo in an area
        // name. A test that only posts to the route cannot tell.
        $page = $this->actingAs($admin, 'admin')
            ->get('/admin/delivery/pincodes')
            ->assertOk();

        $page->assertSee(route('admin.delivery.pincodes.update', $pincode), false)
            // A POST form reaching a PATCH route 405s without the spoofed
            // verb, which is a working route nobody can use - so assert the
            // rendered hidden field, not the Blade directive.
            ->assertSee('name="_method" value="PATCH"', false)
            ->assertSee('name="area_name"', false);

        // Now the fields that form actually carries.
        $this->actingAs($admin, 'admin')
            ->patch("/admin/delivery/pincodes/{$pincode->id}", [
                'pincode' => '422001',
                'area_name' => 'College Road',
                'delivery_charge_paise' => '7500',
            ])
            ->assertRedirect();

        $fresh = $pincode->fresh();

        $this->assertSame('College Road', $fresh?->area_name);
        $this->assertSame(7500, $fresh?->delivery_charge_paise->paise);
        // And the edit did not stop delivery to the area.
        $this->assertSame(true, $fresh?->is_active);
    }

    public function test_a_slot_can_be_added_and_the_cached_list_sees_it(): void
    {
        $slots = app(SlotRepository::class);

        $this->assertCount(0, $slots->active());

        $this->actingAs($this->admin(), 'admin')
            ->post('/admin/delivery/slots', [
                'label' => '9 AM - 12 noon',
                'start_time' => '09:00',
                'end_time' => '12:00',
                'capacity' => 8,
                'is_active' => '1',
            ])
            ->assertRedirect();

        $this->assertCount(1, $slots->active());
        $this->assertSame('9 AM - 12 noon', $slots->active()->first()?->label);
    }

    public function test_capacity_can_be_raised_for_a_busy_weekend(): void
    {
        $slot = DeliverySlot::factory()->withCapacity(5)->create(['label' => 'Morning']);

        $this->actingAs($this->admin(), 'admin')
            ->patch("/admin/delivery/slots/{$slot->id}", [
                'label' => 'Morning',
                'start_time' => '09:00',
                'end_time' => '12:00',
                'capacity' => 30,
            ])
            ->assertRedirect();

        $this->assertSame(30, (int) $slot->fresh()?->capacity);
    }

    public function test_a_slot_ending_before_it_starts_is_refused(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->post('/admin/delivery/slots', [
                'label' => 'Impossible',
                'start_time' => '14:00',
                'end_time' => '09:00',
                'capacity' => 5,
            ])
            ->assertSessionHasErrors('end_time');

        $this->assertSame(0, DeliverySlot::query()->count());
    }

    public function test_closing_the_last_slot_leaves_no_deliverable_dates(): void
    {
        $slot = DeliverySlot::factory()->withCapacity(5)->create();
        ServicePincode::factory()->create(['pincode' => '422001']);

        // Paired with the assertion below: a test that only checked the empty
        // case would pass against a system that never offered any date.
        $this->assertNotEmpty(app(AvailableDatesAction::class)->handle());

        $this->actingAs($this->admin(), 'admin')
            ->post("/admin/delivery/slots/{$slot->id}/toggle")
            ->assertRedirect();

        // One click away from closing checkout for every customer, which is
        // why the screen says so in as many words.
        $this->assertSame([], app(AvailableDatesAction::class)->handle());
    }

    public function test_only_a_role_with_delivery_management_can_reach_these_screens(): void
    {
        $pincode = ServicePincode::factory()->create(['pincode' => '422001']);
        $editor = $this->admin(AdminRole::ContentEditor);

        $this->actingAs($editor, 'admin')->get('/admin/delivery/pincodes')->assertForbidden();
        $this->actingAs($editor, 'admin')->get('/admin/delivery/slots')->assertForbidden();
        $this->actingAs($editor, 'admin')
            ->post("/admin/delivery/pincodes/{$pincode->id}/toggle")
            ->assertForbidden();

        $this->assertSame(true, $pincode->fresh()?->is_active);
    }

    public function test_operations_can_manage_delivery(): void
    {
        // The narrow role is meant to cover the delivery calendar.
        $this->actingAs($this->admin(AdminRole::Operations), 'admin')
            ->get('/admin/delivery/slots')
            ->assertOk();
    }

    public function test_a_guest_cannot_change_the_delivery_footprint(): void
    {
        $pincode = ServicePincode::factory()->create(['pincode' => '422001']);

        $this->post("/admin/delivery/pincodes/{$pincode->id}/toggle")
            ->assertRedirect(route('admin.login'));

        $this->assertSame(true, $pincode->fresh()?->is_active);
    }
}
