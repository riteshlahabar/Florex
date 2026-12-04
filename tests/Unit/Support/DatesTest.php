<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\Support\Dates;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class DatesTest extends TestCase
{
    public function test_it_formats_dates_as_dd_mm_yyyy(): void
    {
        $this->assertSame('04-12-2026', Dates::date('2026-12-04 09:00:00'));
        $this->assertNull(Dates::date(null));
    }

    public function test_it_formats_date_times_as_dd_mm_yyyy_hh_mm(): void
    {
        $this->assertSame('04-12-2026 14:30', Dates::dateTime('2026-12-04 09:00:00 UTC'));
        $this->assertNull(Dates::dateTime(null));
    }

    public function test_it_converts_a_utc_moment_to_ist(): void
    {
        $ist = Dates::ist('2026-12-04 20:30:00 UTC');

        $this->assertSame('Asia/Kolkata', $ist->timezoneName);
        $this->assertSame('05-12-2026 02:00', $ist->format(Dates::DATE_TIME));
    }

    public function test_it_parses_a_dd_mm_yyyy_string_as_an_ist_calendar_date(): void
    {
        $date = Dates::parseDate('05-12-2026');

        $this->assertSame('05-12-2026 00:00', $date->format(Dates::DATE_TIME));
        $this->assertSame('Asia/Kolkata', $date->timezoneName);
    }

    public function test_it_rejects_dates_that_are_not_dd_mm_yyyy(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Dates::parseDate('2026-12-05');
    }

    public function test_today_is_the_ist_calendar_day(): void
    {
        $today = Dates::today();

        $this->assertSame('00:00:00', $today->format('H:i:s'));
        $this->assertSame('Asia/Kolkata', $today->timezoneName);
    }
}
