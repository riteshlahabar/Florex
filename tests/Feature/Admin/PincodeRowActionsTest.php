<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Admin\Enums\AdminRole;
use Florex\Customers\Models\Address;
use Florex\Delivery\Actions\DeletePincodeAction;
use Florex\Delivery\Actions\SavePincodeAction;
use Florex\Delivery\Models\ServicePincode;
use Florex\Orders\Models\Order;

/**
 * The PIN code list's row actions: the Active / Inactive switch, the edit page
 * and the guarded delete. A PIN that an order or saved address uses is never
 * deleted or renamed - it is switched off instead.
 */
class PincodeRowActionsTest extends AdminTestCase
{
    public function test_the_add_form_has_no_switch_and_the_list_has_the_row_actions(): void
    {
        $pin = ServicePincode::factory()->create(['pincode' => '422001']);

        $this->actingAs($this->admin(), 'admin')
            ->get(route('admin.delivery.pincodes'))
            ->assertOk()
            ->assertDontSee('Delivering now')
            ->assertDontSee('name="is_active"', false)
            ->assertSee('pincode-active-'.$pin->id, false)
            ->assertSee(route('admin.delivery.pincodes.toggle', $pin), false)
            ->assertSee(route('admin.delivery.pincodes.edit', $pin), false)
            ->assertSee(route('admin.delivery.pincodes.destroy', $pin), false)
            ->assertDontSee('Stop delivering');
    }

    public function test_a_new_pincode_is_active(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.delivery.pincodes.store'), ['pincode' => '422003', 'area_name' => 'Panchavati'])
            ->assertSessionHasNoErrors();

        $this->assertTrue(ServicePincode::query()->where('pincode', '422003')->sole()->is_active);
    }

    public function test_the_switch_turns_a_pincode_off_and_on_again(): void
    {
        $pin = ServicePincode::factory()->create(['pincode' => '422001', 'is_active' => true]);
        $this->actingAs($this->admin(), 'admin');

        $this->post(route('admin.delivery.pincodes.toggle', $pin))->assertSessionHas('status', 'FLOREX no longer delivers to 422001.');
        $this->assertFalse($pin->refresh()->is_active);

        $this->post(route('admin.delivery.pincodes.toggle', $pin))->assertSessionHas('status', 'FLOREX now delivers to 422001.');
        $this->assertTrue($pin->refresh()->is_active);
    }

    public function test_the_edit_page_saves_pin_area_and_charge(): void
    {
        $pin = ServicePincode::factory()->create(['pincode' => '422001', 'area_name' => 'Collage Road']);
        $this->actingAs($this->admin(), 'admin');

        $this->get(route('admin.delivery.pincodes.edit', $pin))->assertOk()
            ->assertSee('value="422001"', false)->assertSee('txt-danger', false);

        $this->patch(route('admin.delivery.pincodes.update', $pin), [
            'pincode' => '422002', 'area_name' => 'College Road', 'delivery_charge' => '49',
        ])->assertRedirect(route('admin.delivery.pincodes'))->assertSessionHasNoErrors();

        $pin->refresh();
        $this->assertSame(['422002', 'College Road', 4900, true], [
            $pin->pincode, $pin->area_name, $pin->delivery_charge_paise?->paise, $pin->is_active,
        ]);
    }

    public function test_changing_a_pin_used_on_an_order_is_refused(): void
    {
        $pin = ServicePincode::factory()->create(['pincode' => '422001']);
        Order::factory()->create(['pincode' => '422001']);

        $this->actingAs($this->admin(), 'admin')
            ->patch(route('admin.delivery.pincodes.update', $pin), ['pincode' => '422002', 'area_name' => 'College Road'])
            ->assertSessionHasErrors(['pincode' => SavePincodeAction::PIN_IN_USE]);

        $this->assertSame('422001', $pin->refresh()->pincode);
    }

    public function test_an_in_use_pin_can_still_have_its_area_edited(): void
    {
        $pin = ServicePincode::factory()->create(['pincode' => '422001']);
        Order::factory()->create(['pincode' => '422001']);

        $this->actingAs($this->admin(), 'admin')
            ->patch(route('admin.delivery.pincodes.update', $pin), ['pincode' => '422001', 'area_name' => 'Renamed'])
            ->assertSessionHasNoErrors();

        $this->assertSame('Renamed', $pin->refresh()->area_name);
    }

    public function test_an_unused_pincode_is_deleted(): void
    {
        $pin = ServicePincode::factory()->create(['pincode' => '422001']);

        $this->actingAs($this->admin(), 'admin')
            ->delete(route('admin.delivery.pincodes.destroy', $pin))
            ->assertRedirect(route('admin.delivery.pincodes'))
            ->assertSessionHas('status', 'PIN code 422001 deleted.');

        $this->assertSame(0, ServicePincode::query()->count());
    }

    public function test_a_pincode_on_an_order_is_refused_and_kept(): void
    {
        $pin = ServicePincode::factory()->create(['pincode' => '422001']);
        Order::factory()->create(['pincode' => '422001']);

        $this->actingAs($this->admin(), 'admin')
            ->delete(route('admin.delivery.pincodes.destroy', $pin))
            ->assertSessionHasErrors(['delete' => 'This PIN code is in use on orders or saved addresses - switch it off instead.']);

        $this->assertTrue(ServicePincode::query()->whereKey($pin->id)->exists());
    }

    public function test_a_pincode_on_a_saved_address_is_refused_and_kept(): void
    {
        $pin = ServicePincode::factory()->create(['pincode' => '422001']);
        $order = Order::factory()->create(['pincode' => '422009']);
        Address::query()->create([
            'user_id' => $order->user_id, 'label' => 'Home', 'recipient_name' => 'Asha Kulkarni',
            'recipient_phone' => '9822001100', 'pincode' => '422001', 'area' => 'College Road',
            'full_address' => '12 Rose Villa, College Road, Nashik', 'is_default' => true,
        ]);

        $this->actingAs($this->admin(), 'admin')
            ->delete(route('admin.delivery.pincodes.destroy', $pin))
            ->assertSessionHasErrors(['delete' => DeletePincodeAction::IN_USE]);

        $this->assertTrue(ServicePincode::query()->whereKey($pin->id)->exists());
    }

    public function test_a_role_without_the_delivery_ability_is_forbidden(): void
    {
        $pin = ServicePincode::factory()->create(['pincode' => '422001', 'is_active' => true]);
        $this->actingAs($this->admin(AdminRole::ContentEditor), 'admin');

        $this->post(route('admin.delivery.pincodes.toggle', $pin))->assertForbidden();
        $this->get(route('admin.delivery.pincodes.edit', $pin))->assertForbidden();
        $this->patch(route('admin.delivery.pincodes.update', $pin), ['pincode' => '422002', 'area_name' => 'X area'])->assertForbidden();
        $this->delete(route('admin.delivery.pincodes.destroy', $pin))->assertForbidden();

        $pin->refresh();
        $this->assertSame(['422001', true], [$pin->pincode, $pin->is_active]);
    }
}
