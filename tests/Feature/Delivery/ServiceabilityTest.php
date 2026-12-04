<?php

declare(strict_types=1);

namespace Tests\Feature\Delivery;

use Florex\Delivery\Actions\CheckServiceabilityAction;
use Florex\Delivery\Models\ServicePincode;
use Tests\Feature\DomainTestCase;

/**
 * Business rule 2: only admin-configured Nashik PIN codes are serviceable.
 */
class ServiceabilityTest extends DomainTestCase
{
    private CheckServiceabilityAction $action;

    protected function setUp(): void
    {
        parent::setUp();

        $this->action = app(CheckServiceabilityAction::class);
    }

    public function test_a_configured_pincode_is_serviceable_and_returns_its_area(): void
    {
        ServicePincode::factory()->create([
            'pincode' => '422001',
            'area_name' => 'College Road',
            'delivery_charge_paise' => 7500,
        ]);

        $result = $this->action->handle('422001');

        $this->assertTrue($result->isServiceable);
        $this->assertSame('College Road', $result->areaName);
        $this->assertSame(7500, $result->deliveryCharge->paise);
    }

    public function test_an_unknown_pincode_is_not_serviceable(): void
    {
        ServicePincode::factory()->create(['pincode' => '422001']);

        $result = $this->action->handle('411001');

        $this->assertFalse($result->isServiceable);
        $this->assertNull($result->areaName);
        $this->assertSame(0, $result->deliveryCharge->paise);
    }

    public function test_a_deactivated_pincode_stops_being_serviceable(): void
    {
        ServicePincode::factory()->inactive()->create(['pincode' => '422001']);

        $this->assertFalse($this->action->handle('422001')->isServiceable);
    }

    public function test_surrounding_whitespace_in_the_submitted_pincode_is_ignored(): void
    {
        ServicePincode::factory()->create(['pincode' => '422001']);

        $this->assertTrue($this->action->handle('  422001 ')->isServiceable);
    }

    public function test_a_pincode_without_its_own_charge_falls_back_to_the_setting(): void
    {
        $this->setSettings(['delivery.default_charge_paise' => '9900']);
        ServicePincode::factory()->withoutOwnCharge()->create(['pincode' => '422001']);

        $this->assertSame(9900, $this->action->handle('422001')->deliveryCharge->paise);
    }

    public function test_it_exposes_paise_and_a_display_string_for_the_api(): void
    {
        ServicePincode::factory()->create([
            'pincode' => '422001',
            'area_name' => 'Gangapur Road',
            'delivery_charge_paise' => 109550,
        ]);

        $payload = $this->action->handle('422001')->toArray();

        $this->assertTrue($payload['is_serviceable']);
        $this->assertSame('Gangapur Road', $payload['area_name']);
        $this->assertSame(109550, $payload['delivery_charge']['paise']);
        $this->assertSame('₹1,095.50', $payload['delivery_charge']['display']);
    }
}
