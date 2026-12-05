<?php

declare(strict_types=1);

namespace Florex\Content\Actions;

use Florex\Content\Models\Media;
use Florex\Content\Repositories\MediaRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Stores an uploaded image in the media library.
 *
 * The file is renamed to a random name (`hashName()`), so an upload can never
 * choose its own path, overwrite another file, or carry a `.php` name into a
 * web-served folder. The extension comes from the validated content, not the
 * client's filename.
 */
class UploadMediaAction
{
    public const DISK = 'media';

    /** The folder the disk root is served at, relative to public/. */
    public const PUBLIC_PREFIX = 'uploads/';

    public function __construct(private readonly MediaRepository $media) {}

    public function handle(UploadedFile $file, ?string $alt, ?int $uploadedBy): Media
    {
        $stored = $file->store('media/'.now()->format('Y/m'), self::DISK);
        [$width, $height] = $this->dimensions($file);

        return $this->media->create([
            'path' => self::PUBLIC_PREFIX.$stored,
            'disk' => self::DISK,
            'mime' => (string) $file->getMimeType(),
            'size' => (int) $file->getSize(),
            'width' => $width,
            'height' => $height,
            'alt' => $alt,
        ], $uploadedBy);
    }

    /**
     * @return array{0: int|null, 1: int|null}
     */
    private function dimensions(UploadedFile $file): array
    {
        $size = @getimagesize((string) $file->getRealPath());

        return $size === false ? [null, null] : [$size[0], $size[1]];
    }

    /**
     * The disk-relative path of a stored media row, for deleting the file.
     */
    public static function diskPath(Media $media): string
    {
        return str_starts_with($media->path, self::PUBLIC_PREFIX)
            ? substr($media->path, strlen(self::PUBLIC_PREFIX))
            : $media->path;
    }

    public static function exists(Media $media): bool
    {
        return Storage::disk(self::DISK)->exists(self::diskPath($media));
    }
}
