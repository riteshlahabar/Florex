<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\Support\Money;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_it_converts_rupee_strings_to_paise(): void
    {
        $this->assertSame(79500, Money::fromRupees('795')->paise);
        $this->assertSame(109550, Money::fromRupees('1095.50')->paise);
        $this->assertSame(50, Money::fromRupees('0.50')->paise);
        $this->assertSame(5, Money::fromRupees('0.05')->paise);
        $this->assertSame(-79500, Money::fromRupees('-795')->paise);
    }

    public function test_it_rejects_rupee_amounts_with_more_than_two_decimals(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::fromRupees('795.123');
    }

    public function test_it_formats_with_indian_digit_grouping(): void
    {
        $this->assertSame('₹795', Money::fromPaise(79500)->format());
        $this->assertSame('₹1,095.50', Money::fromPaise(109550)->format());
        $this->assertSame('₹1,00,000', Money::fromPaise(10000000)->format());
        $this->assertSame('₹0', Money::zero()->format());
        $this->assertSame('-₹795', Money::fromPaise(-79500)->format());
    }

    public function test_it_renders_a_two_place_rupee_string(): void
    {
        $this->assertSame('795.00', Money::fromPaise(79500)->rupees());
        $this->assertSame('1095.50', Money::fromPaise(109550)->rupees());
        $this->assertSame('-795.05', Money::fromPaise(-79505)->rupees());
    }

    public function test_it_adds_subtracts_and_multiplies_in_paise(): void
    {
        $price = Money::fromPaise(79500);

        $this->assertSame(238500, $price->times(3)->paise);
        $this->assertSame(89500, $price->plus(Money::fromPaise(10000))->paise);
        $this->assertSame(69500, $price->minus(Money::fromPaise(10000))->paise);
        $this->assertTrue($price->minus($price)->isZero());
        $this->assertTrue($price->minus(Money::fromPaise(80000))->isNegative());
        $this->assertTrue($price->equals(Money::fromRupees('795')));
    }

    public function test_it_exposes_paise_and_a_display_string_for_api_responses(): void
    {
        $this->assertSame(
            ['paise' => 109550, 'display' => '₹1,095.50'],
            Money::fromPaise(109550)->toArray()
        );

        $this->assertSame('{"paise":79500,"display":"\u20b9795"}', json_encode(Money::fromPaise(79500)));
    }
}
