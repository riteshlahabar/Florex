<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Pages are asserted on markup, not on built assets, so no test depends on
     * `npm run build` having been run (public/build is not committed).
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }
}
