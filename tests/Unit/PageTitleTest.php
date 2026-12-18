<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Html\PageTitle;
use PHPUnit\Framework\TestCase;

/**
 * The brand suffix goes on the tab title once, never twice.
 */
class PageTitleTest extends TestCase
{
    public function test_the_brand_is_added_once(): void
    {
        $this->assertSame('Red Roses | FLOREX', PageTitle::make('Red Roses', 'FLOREX', 'Default'));
        $this->assertSame('Red Roses | FLOREX', PageTitle::make('Red Roses | FLOREX', 'FLOREX', 'Default'));
        $this->assertSame('About FLOREX | Flower Exchange', PageTitle::make('About FLOREX | Flower Exchange', 'FLOREX', 'Default'));
    }

    public function test_no_title_uses_the_default_and_no_brand_adds_nothing(): void
    {
        $this->assertSame('Default', PageTitle::make(null, 'FLOREX', 'Default'));
        $this->assertSame('Default', PageTitle::make('  ', 'FLOREX', 'Default'));
        $this->assertSame('Roses', PageTitle::make('Roses', null, 'Default'));
    }
}
