<?php

declare(strict_types=1);

namespace Florex\Delivery\Database\Seeders;

use Florex\Delivery\Models\DeliverySlot;
use Florex\Delivery\Models\ServicePincode;
use Florex\Delivery\Support\SlotTimes;
use Illuminate\Database\Seeder;

/**
 * Serviceable PIN codes and the prototype delivery slots.
 *
 * The PIN rows below are Nashik city PIN codes with their localities as a
 * starting point - the authoritative list, charges and area names come from the
 * client and are edited in admin. Adding a fourth slot needs no code change.
 */
class DeliverySeeder extends Seeder
{
    public function run(): void
    {
        // Where every Indian PIN is: fills District and State on an address.
        // Skipped under the test suite: 19,300 rows on every seeded test would
        // triple its run time, and the tests that need it seed their own rows
        // (ServiceAreaAdminTest loads the full file once).
        if (! app()->runningUnitTests()) {
            $this->call(IndiaPincodesSeeder::class);
        }

        foreach ($this->pincodes() as [$pincode, $areaName, $chargePaise]) {
            ServicePincode::query()->updateOrCreate(
                ['pincode' => $pincode],
                ['area_name' => $areaName, 'delivery_charge_paise' => $chargePaise, 'is_active' => true],
            );
        }

        // Keyed on the times, and labelled by the same builder as a slot the
        // admin adds (SaveSlotAction), so seeded and new slots read alike.
        foreach ($this->slots() as [$startTime, $endTime, $capacity]) {
            DeliverySlot::query()->updateOrCreate(
                ['start_time' => $startTime, 'end_time' => $endTime],
                [
                    'label' => SlotTimes::label($startTime, $endTime),
                    'capacity' => $capacity,
                    'sort_order' => SlotTimes::sortOrder($startTime),
                    'is_active' => true,
                ],
            );
        }
    }

    /**
     * @return array<int, array{0: string, 1: string, 2: int|null}>
     */
    private function pincodes(): array
    {
        return [
            ['422001', 'Nashik City', 5000],
            ['422002', 'Nashik Road', 5000],
            ['422003', 'Deolali Camp', 6000],
            ['422004', 'Panchavati', 5000],
            ['422005', 'Satpur', 6000],
            ['422006', 'Gangapur Road', 5000],
            ['422007', 'Nashik West', 6000],
            ['422008', 'Indira Nagar', 5000],
            ['422009', 'CIDCO', 5000],
            ['422010', 'Ambad', 6000],
            ['422011', 'Pathardi Phata', 6000],
            ['422013', 'Adgaon', 7000],
        ];
    }

    /**
     * The three prototype slots. Capacity is per date, enforced by the locked
     * slot_bookings counter.
     *
     * @return array<int, array{0: string, 1: string, 2: int}>
     */
    private function slots(): array
    {
        return [
            ['09:00:00', '12:00:00', 25],
            ['12:00:00', '15:00:00', 25],
            ['15:00:00', '18:00:00', 25],
        ];
    }
}
