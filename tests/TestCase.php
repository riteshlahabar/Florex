<?php

namespace Tests;

use App\Support\Images\ImageStore;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;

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

        // Never let a test write into the real public/uploads. Not Storage::fake():
        // that empties a shared folder, which breaks a second suite run at the same time.
        config(['filesystems.disks.'.ImageStore::DISK.'.root' => sys_get_temp_dir().'/florex-test-uploads']);
        Storage::forgetDisk(ImageStore::DISK);
    }
}
