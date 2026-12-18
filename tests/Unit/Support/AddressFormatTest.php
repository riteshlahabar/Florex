<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\Support\Address\AddressFormat;
use PHPUnit\Framework\TestCase;

class AddressFormatTest extends TestCase
{
    private const FULL = [
        'pincode' => '422013',
        'state' => 'Maharashtra',
        'district' => 'Nashik',
        'landmark' => 'Near the temple',
        'city' => 'Adgaon',
        'area' => 'Gangapur Road',
        'full_address' => 'Flat 12, Shanti Residency, MG Road',
    ];

    public function test_an_address_reads_in_the_standard_order(): void
    {
        $this->assertSame([
            'Flat 12, Shanti Residency, MG Road',
            'Gangapur Road, Adgaon',
            'Near the temple',
            'Dist. Nashik, Maharashtra – 422013',
        ], AddressFormat::lines(self::FULL));
        $this->assertSame(
            ['Address', 'Area / Locality', 'City / Village', 'Landmark', 'District', 'State', 'PIN code'],
            array_values(AddressFormat::LABELS),
        );
        $this->assertSame(
            ['Flat 12, Shanti Residency, MG Road', 'Gangapur Road', 'Adgaon', 'Near the temple', 'Nashik', 'Maharashtra', '422013'],
            AddressFormat::values(self::FULL),
        );
    }

    public function test_empty_parts_are_skipped(): void
    {
        $old = [...self::FULL, 'landmark' => ' ', 'city' => null, 'district' => null, 'state' => null];

        $this->assertSame('Flat 12, Shanti Residency, MG Road, Gangapur Road, 422013', AddressFormat::line($old));
        $this->assertSame([], AddressFormat::lines([]));
    }

    public function test_a_district_already_written_as_one_is_not_named_twice(): void
    {
        $this->assertStringContainsString(', Dist Nashik, ', AddressFormat::line([...self::FULL, 'district' => 'Dist Nashik']));
    }
}
