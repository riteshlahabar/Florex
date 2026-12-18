<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use Florex\Admin\Models\AdminUser;
use Florex\Customers\Models\Address;
use Florex\Delivery\Models\IndiaPincode;
use Florex\Orders\Http\Livewire\Admin\OrdersTable;
use Florex\Orders\Models\Order;
use Livewire\Livewire;
use Tests\Feature\Api\Orders\OrderTestCase;

/**
 * The standard address over the API: an app installed before the district
 * existed keeps working, and what it leaves out is filled in, never guessed.
 */
class StandardAddressApiTest extends OrderTestCase
{
    public function test_an_older_app_can_save_and_edit_without_city_district_or_state(): void
    {
        [, $token] = $this->customerWithToken();

        $id = $this->asCustomer($token, 'POST', 'addresses', $this->oldAddress())
            ->assertCreated()
            ->assertJsonPath('data.district', null)
            ->json('data.id');

        // Once the PIN directory is loaded, the district comes from the PIN.
        $this->directory();
        $this->asCustomer($token, 'PATCH', "addresses/{$id}", $this->oldAddress())
            ->assertOk()
            ->assertJsonPath('data.district', 'Nashik')
            ->assertJsonPath('data.state', 'Maharashtra');
    }

    public function test_an_older_apps_edit_does_not_undo_what_was_set_on_the_website(): void
    {
        $this->directory();
        [$user, $token] = $this->customerWithToken();
        $address = Address::query()->create([...$this->oldAddress(), 'user_id' => $user->id, 'city' => 'Ozar', 'district' => 'Dindori', 'state' => 'Maharashtra']);

        $this->asCustomer($token, 'PATCH', "addresses/{$address->id}", $this->oldAddress())
            ->assertOk()
            ->assertJsonPath('data.city', 'Ozar')
            ->assertJsonPath('data.district', 'Dindori');
    }

    public function test_a_district_that_is_sent_must_not_be_blank(): void
    {
        [, $token] = $this->customerWithToken();

        $this->asCustomer($token, 'POST', 'addresses', [...$this->oldAddress(), 'district' => ''])
            ->assertStatus(422)
            ->assertJsonPath('error.errors.district.0', 'Please enter the district.');
        $this->asCustomer($token, 'POST', 'addresses', [...$this->oldAddress(), 'district' => 'Dindori'])
            ->assertCreated()
            ->assertJsonPath('data.district', 'Dindori');
    }

    public function test_house_and_street_are_still_accepted_and_reported_only_while_current(): void
    {
        [, $token] = $this->customerWithToken();
        $old = [...$this->oldAddress(), 'full_address' => null, 'house_number' => '12A', 'street' => 'MG Road'];

        $id = $this->asCustomer($token, 'POST', 'addresses', $old)->assertCreated()
            ->assertJsonPath('data.full_address', '12A, MG Road')
            ->assertJsonPath('data.house_number', '12A')
            ->json('data.id');

        $this->asCustomer($token, 'PATCH', "addresses/{$id}", $this->oldAddress())->assertOk()
            ->assertJsonPath('data.full_address', '12 Rose Villa, College Road')
            ->assertJsonPath('data.house_number', null);
        $this->assertDatabaseHas('addresses', ['id' => $id, 'house_number' => '12A', 'street' => 'MG Road']);
    }

    public function test_an_older_apps_order_takes_the_place_from_its_saved_address(): void
    {
        [$user, $token] = $this->customerWithCart(79500);
        Address::query()->create([...$this->oldAddress(), 'user_id' => $user->id, 'city' => 'Ozar', 'district' => 'Dindori', 'state' => 'Maharashtra']);

        $this->asCustomer($token, 'POST', 'orders', $this->orderPayload(84500, ['full_address' => '12 Rose Villa, College Road', 'payment_method' => 'cod']))
            ->assertCreated()
            ->assertJsonPath('data.recipient.city', 'Ozar')
            ->assertJsonPath('data.recipient.district', 'Dindori');
    }

    public function test_the_pin_check_says_where_the_pin_is(): void
    {
        $this->directory();

        $this->getJson($this->url('delivery/check/'.self::PINCODE))->assertOk()
            ->assertJsonPath('data.district', 'Nashik')
            ->assertJsonPath('data.state', 'Maharashtra');
        $this->getJson($this->url('delivery/check/400001'))->assertOk()->assertJsonPath('data.district', null);
    }

    public function test_the_order_export_has_the_standard_columns_in_order(): void
    {
        Order::factory()->create(['full_address' => '12 Rose Villa', 'area' => 'College Road', 'city' => 'Ozar', 'landmark' => 'Clock tower', 'district' => 'Dindori']);

        $this->actingAs(AdminUser::factory()->manager()->create(), 'admin');
        $csv = base64_decode((string) data_get(Livewire::test(OrdersTable::class)->call('export', 'csv')->effects, 'download.content'));

        $this->assertStringContainsString('Address,Area / Locality,City / Village,Landmark,District,State,PIN code', str_replace('"', '', $csv));
        $this->assertStringContainsString('12 Rose Villa,College Road,Ozar,Clock tower,Dindori,Maharashtra,422001', str_replace('"', '', $csv));
    }

    public function test_the_migrations_can_be_rolled_back_without_touching_the_address(): void
    {
        [$user] = $this->customerWithToken();
        $address = Address::query()->create([...$this->oldAddress(), 'user_id' => $user->id, 'house_number' => '12A', 'district' => 'Nashik']);
        $migration = require base_path('app/Modules/Customers/Database/Migrations/2026_12_17_200000_add_district_to_addresses.php');

        $migration->down();
        $migration->up();

        $address->refresh();
        $this->assertNull($address->district);
        $this->assertSame(['12A', '12 Rose Villa, College Road'], [$address->house_number, $address->full_address]);
    }

    private function directory(): void
    {
        IndiaPincode::query()->create(['pincode' => self::PINCODE, 'district' => 'Nashik', 'state' => 'Maharashtra']);
    }

    /** @return array<string, string> exactly what the app installed today sends */
    private function oldAddress(): array
    {
        return [
            'label' => 'Home',
            'recipient_name' => 'Asha Kulkarni',
            'recipient_phone' => '9822001100',
            'pincode' => self::PINCODE,
            'area' => 'College Road',
            'full_address' => '12 Rose Villa, College Road',
        ];
    }
}
