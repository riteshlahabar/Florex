<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Admin\Export\SafeCell;
use PHPUnit\Framework\TestCase;

class SafeCellTest extends TestCase
{
    public function test_formula_starts_are_neutralised(): void
    {
        foreach (['=HYPERLINK("x")', '+1+2', '-2+3', '@SUM(A1)', "\tx"] as $evil) {
            $this->assertSame("'".$evil, SafeCell::value($evil));
        }
    }

    public function test_plain_text_and_numbers_are_untouched(): void
    {
        $this->assertSame('Asha', SafeCell::value('Asha'));
        $this->assertSame('-12.50', SafeCell::value('-12.50'));
        $this->assertSame(795, SafeCell::value(795));
        $this->assertNull(SafeCell::value(null));
    }
}
