<?php

declare(strict_types=1);

namespace Florex\Content\Data;

use Illuminate\Http\UploadedFile;

/**
 * The phone images posted with a banner slider's banners: a new file for a
 * saved banner (by its id) or removing its current one, and the file chosen
 * with each new upload (by the upload's place in `banner_files[]`). A saved
 * banner in none of these keeps the mobile image it has.
 */
final readonly class BannerMobileImages
{
    /**
     * @param  array<int, UploadedFile>  $uploads  by saved banner id
     * @param  array<int, int>  $removals  saved banner ids
     * @param  array<int, UploadedFile>  $newUploads  by the new upload's offset
     */
    public function __construct(
        public array $uploads = [],
        public array $removals = [],
        public array $newUploads = [],
    ) {}

    public function isEmpty(): bool
    {
        return $this->uploads === [] && $this->removals === [] && $this->newUploads === [];
    }

    public function uploadFor(int $bannerId): ?UploadedFile
    {
        return $this->uploads[$bannerId] ?? null;
    }

    public function removes(int $bannerId): bool
    {
        return in_array($bannerId, $this->removals, true);
    }

    public function newUploadAt(int $offset): ?UploadedFile
    {
        return $this->newUploads[$offset] ?? null;
    }
}
