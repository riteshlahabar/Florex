<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use Florex\Content\Models\Setting;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Delivery\Models\ServicePincode;

/**
 * The three read-only delivery questions - business rules 1, 2 and 4.
 *
 * None of these answers binds the order: PlaceOrderAction re-checks every one
 * of them. What the API owes the client is an honest answer in the documented
 * shape, and an unserviceable PIN answered as a fact rather than an error.
 */
class DeliveryEndpointsTest extends ApiTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->setSettings([
            'delivery.min_lead_days' => '1',
            'delivery.max_advance_days' => '7',
            'delivery.default_charge_paise' => '5000',
        ]);
    }

    public function test_a_serviceable_pincode_answers_with_its_area_and_charge(): void
    {
        ServicePincode::factory()->create([
            'pincode' => '422001',
            'area_name' => 'College Road',
            'delivery_charge_paise' => 7500,
        ]);

        $this->getJson($this->url('delivery/check/422001'))
            ->assertOk()
            ->assertJsonPath('data.is_serviceable', true)
            ->assertJsonPath('data.area_name', 'College Road')
            // Money is never a bare number: paise to compute with, a display
            // string so the client does no currency maths.
            ->assertJsonPath('data.delivery_charge.paise', 7500)
            ->assertJsonPath('data.delivery_charge.display', '₹75');
    }

    public function test_an_unserviceable_pincode_is_a_fact_not_an_error(): void
    {
        $this->getJson($this->url('delivery/check/400001'))
            ->assertOk()
            ->assertJsonPath('data.is_serviceable', false)
            ->assertJsonPath('data.area_name', null);
    }

    public function test_a_malformed_pincode_is_a_field_error(): void
    {
        $this->getJson($this->url('delivery/check/12ab'))
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_FAILED')
            ->assertJsonPath('error.errors.pincode.0', 'A PIN code is 6 digits.');
    }

    public function test_available_dates_are_returned_in_both_shapes(): void
    {
        DeliverySlot::factory()->withCapacity(5)->create();

        $response = $this->getJson($this->url('delivery/dates'))->assertOk();

        $dates = $response->json('data');

        $this->assertNotEmpty($dates);
        // dd-mm-yyyy to show, ISO to sort and compare against.
        $this->assertMatchesRegularExpression('/^\d{2}-\d{2}-\d{4}$/', $dates[0]['date']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $dates[0]['iso']);
    }

    public function test_slots_report_the_places_left(): void
    {
        $slot = DeliverySlot::factory()->withCapacity(4)->create();
        $date = now()->addDays(2)->format('d-m-Y');

        $this->getJson($this->url('delivery/slots?date='.$date))
            ->assertOk()
            ->assertJsonPath('data.0.slot_id', $slot->id)
            ->assertJsonPath('data.0.remaining', 4)
            ->assertJsonPath('data.0.is_available', true);
    }

    public function test_slots_require_a_date_in_the_project_format(): void
    {
        $this->getJson($this->url('delivery/slots'))
            ->assertStatus(422)
            ->assertJsonPath('error.errors.date.0', 'Please choose a delivery date.');

        $this->getJson($this->url('delivery/slots?date=2026-12-25'))
            ->assertStatus(422)
            ->assertJsonPath('error.errors.date.0', 'Please give the date as dd-mm-yyyy.');
    }

    /**
     * @param  array<string, string>  $values
     */
    private function setSettings(array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value, 'group' => 'test']);
        }

        app(SettingsRepository::class)->forget();
    }
}
