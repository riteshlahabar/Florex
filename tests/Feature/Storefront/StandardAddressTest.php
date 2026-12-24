<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Admin\Models\AdminUser;
use Florex\Customers\Models\Address;
use Florex\Delivery\Models\IndiaPincode;
use Florex\Notifications\Support\OrderNotificationContext;
use Florex\Orders\Models\Order;

/**
 * The standard address on the website: what the form asks for, what an address
 * saved before the format keeps, and the one order every screen shows it in.
 */
class StandardAddressTest extends CheckoutTestCase
{
    public function test_the_form_asks_for_the_standard_fields_in_order(): void
    {
        $this->signIn();

        $this->get(route('account.addresses'))->assertOk()
            ->assertSeeInOrder(['name="full_address"', 'name="area"', 'name="city"', 'name="landmark"', 'name="district"', 'name="state"', 'name="pincode"'], false)
            ->assertDontSee('name="house_number"', false)
            ->assertDontSee('name="street"', false);
    }

    public function test_only_the_landmark_may_be_left_out(): void
    {
        $customer = $this->signIn();

        $this->post(route('account.addresses.store'), [...$this->standard(), 'landmark' => ''])->assertSessionHasNoErrors();
        $this->assertSame('Dindori', Address::query()->where('user_id', $customer->id)->sole()->district);

        foreach (['full_address', 'area', 'city', 'district', 'state', 'pincode'] as $field) {
            $this->post(route('account.addresses.store'), [...$this->standard(), $field => ''])->assertSessionHasErrors([$field]);
        }
    }

    public function test_editing_the_address_never_blanks_the_old_house_and_street(): void
    {
        $customer = $this->signIn();
        $address = Address::query()->create($this->rawAddress($customer->id, [
            'house_number' => '12A', 'street' => 'MG Road', 'full_address' => '12A, MG Road',
        ]));

        $this->get(route('account.addresses.edit', $address->id))->assertOk()->assertSee('value="12A, MG Road"', false);
        $this->patch(route('account.addresses.update', $address->id), $this->standard())->assertSessionHasNoErrors();

        $address->refresh();
        $this->assertSame(['12A', 'MG Road'], [$address->house_number, $address->street]);
        $this->assertSame('Flat 4, Rose Villa, Canada Corner', $address->full_address);
    }

    public function test_an_address_without_a_district_still_shows_and_checks_out(): void
    {
        IndiaPincode::query()->create(['pincode' => '422001', 'district' => 'Nashik', 'state' => 'Maharashtra']);
        $customer = $this->signIn();
        $address = Address::query()->create($this->rawAddress($customer->id, ['is_default' => true]));
        $this->cartFor($customer);

        $this->get(route('account.addresses'))->assertOk()->assertSee('12 Rose Villa, College Road, Nashik<br>College Road<br>422001', false);

        $this->placeOrder($address)->assertSessionHasNoErrors();

        $order = Order::query()->sole();
        $this->assertSame(['Nashik', 'Nashik', 'Maharashtra'], [$order->city, $order->district, $order->state]);
        // The saved address itself is not rewritten by ordering.
        $this->assertNull($address->refresh()->district);
    }

    public function test_the_order_keeps_its_own_copy_and_every_screen_shows_the_same_order(): void
    {
        $customer = $this->signIn();
        $address = Address::query()->create([...$this->standard(), 'user_id' => $customer->id, 'is_default' => true]);
        $this->cartFor($customer);
        $this->placeOrder($address)->assertSessionHasNoErrors();
        $address->update(['full_address' => 'Somewhere else', 'district' => 'Pune']);

        $order = Order::query()->sole();
        $html = 'Flat 4, Rose Villa, Canada Corner<br>College Road, Ozar<br>Opposite the bank<br>Dist. Dindori, Maharashtra – 422001';

        $this->get(route('order.success', $order->order_number))->assertOk()->assertSee($html, false);
        $this->get(route('account.orders.show', $order->order_number))->assertOk()->assertSee($html, false);
        $this->actingAs(AdminUser::factory()->manager()->create(), 'admin')
            ->get(route('admin.orders.show', $order->order_number))->assertOk()->assertSee($html, false);
        $this->assertSame(
            str_replace('<br>', ', ', $html),
            OrderNotificationContext::variables($order)['full_address'],
        );
    }

    public function test_the_shops_own_address_follows_the_format_and_skips_blank_parts(): void
    {
        $this->setSettings(['contact.address' => 'Nashik, Maharashtra, India']);
        $this->get(route('contact'))->assertOk()->assertSee('<b>Location</b><br>Nashik, Maharashtra, India', false);

        $this->setSettings([
            'contact.address' => 'Shop 3, Flower Market', 'contact.area' => 'Panchavati', 'contact.city' => 'Nashik',
            'contact.district' => 'Nashik', 'contact.state' => 'Maharashtra', 'contact.pincode' => '422003',
        ]);
        $this->get(route('contact'))->assertOk()
            ->assertSee('Shop 3, Flower Market<br>Panchavati, Nashik<br>Dist. Nashik, Maharashtra – 422003', false);
    }

    /** @return array<string, string> */
    private function standard(): array
    {
        return [
            'label' => 'Home',
            'recipient_name' => 'Asha Kulkarni',
            'recipient_phone' => '9822001100',
            'full_address' => 'Flat 4, Rose Villa, Canada Corner',
            'area' => 'College Road',
            'city' => 'Ozar',
            'landmark' => 'Opposite the bank',
            'district' => 'Dindori',
            'state' => 'Maharashtra',
            'pincode' => '422001',
        ];
    }
}
