<?php

declare(strict_types=1);

namespace App\Support\Images;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\FilesystemException;

/**
 * Image files for the module upload controls (products, categories, banners,
 * offers, homepage sections, brand settings, customer profile photos). There is no central library:
 * each record stores the public path of its own file.
 *
 * - Uploads get a random name (`hashName()`), so a client can never choose a
 *   path, overwrite another file or plant a `.php` file; the extension comes
 *   from the validated content.
 * - A file is deleted only when no record anywhere still points at it, and only
 *   if it lives under `uploads/` - seeded artwork under `images/` is never
 *   deleted.
 * - Files follow the database transaction they are used in: a rollback deletes
 *   the files stored in it, and a replaced file goes only after the commit.
 */
class ImageStore
{
    public const DISK = 'uploads';

    /** The folder the disk root is served at, relative to public/. */
    public const PUBLIC_PREFIX = 'uploads/';

    /**
     * "Under 2 MB". The panel reduces a larger photo in the browser first; this
     * is the server's own check. 2000 KB rather than 2048, so it sits below
     * PHP's default `upload_max_filesize` of 2M instead of on the same edge.
     */
    public const MAX_KILOBYTES = 2000;

    public const HELP = 'JPG, PNG or WebP. Larger photos are reduced to under 2 MB.';

    /**
     * Every column that holds an image path. A new image column must be added
     * here, or replacing an image elsewhere could delete a file it still shows.
     *
     * @var array<string, array<int, string>>
     */
    public const REFERENCES = [
        'product_images' => ['path'],
        'product_variant_images' => ['path'],
        'categories' => ['image'],
        'banners' => ['image', 'mobile_image'],
        'offers' => ['banner'],
        'settings' => ['value'],
        'users' => ['avatar'],
    ];

    /**
     * JSON columns that can hold an image path inside them.
     *
     * @var array<string, string>
     */
    public const JSON_REFERENCES = [
        'home_sections' => 'config',
    ];

    /**
     * Validation for an uploaded image field.
     *
     * @return array<int, string>
     */
    public static function rules(bool $required = false): array
    {
        return [
            $required ? 'required' : 'nullable',
            'file',
            'image',
            'mimes:jpg,jpeg,png,webp',
            'extensions:jpg,jpeg,png,webp',
            'max:'.self::MAX_KILOBYTES,
        ];
    }

    /**
     * Field-specific messages for an uploaded image field.
     *
     * @return array<string, string>
     */
    public static function messages(string $field, string $label = 'Image'): array
    {
        return [
            "{$field}.required" => "Choose a {$label} to upload.",
            "{$field}.file" => "{$label} must be an image file.",
            "{$field}.image" => "{$label} must be an image file.",
            "{$field}.mimes" => "{$label} must be JPG, PNG or WebP.",
            "{$field}.extensions" => "{$label} must be JPG, PNG or WebP.",
            "{$field}.max" => "{$label} must be under 2 MB. Please choose a smaller photo.",
            // PHP refused the file itself: over upload_max_filesize, or cut off on the way.
            "{$field}.uploaded" => "{$label} could not be uploaded. It must be under 2 MB - please choose a smaller photo and try again.",
        ];
    }

    public function store(UploadedFile $file, string $folder): string
    {
        try {
            $stored = $file->store(trim($folder, '/').'/'.now()->format('Y/m'), self::DISK);
        } catch (FilesystemException $e) {
            report($e);

            throw ImageNotSavedException::notWritable($e);
        }

        DB::afterRollBack(fn () => Storage::disk(self::DISK)->delete((string) $stored));

        return self::PUBLIC_PREFIX.$stored;
    }

    /**
     * The value to save for an image field: a new upload wins, a removal
     * clears it, otherwise the current path stays.
     */
    public function resolve(?UploadedFile $upload, bool $remove, ?string $current, string $folder): ?string
    {
        if ($upload !== null) {
            return $this->store($upload, $folder);
        }

        return $remove ? null : $current;
    }

    /**
     * Deletes the file behind a path that nothing references any more. Call
     * after the record that dropped it has been saved. Inside a transaction
     * the file goes only once that commits.
     */
    public function deleteIfUnused(?string $path): void
    {
        if ($path === null || ! str_starts_with($path, self::PUBLIC_PREFIX)) {
            return;
        }

        DB::afterCommit(function () use ($path): void {
            if (! $this->isUsed($path)) {
                Storage::disk(self::DISK)->delete(substr($path, strlen(self::PUBLIC_PREFIX)));
            }
        });
    }

    public function isUsed(string $path): bool
    {
        foreach (self::REFERENCES as $table => $columns) {
            foreach ($columns as $column) {
                if (DB::table($table)->where($column, $path)->exists()) {
                    return true;
                }
            }
        }

        // JSON columns are small (a handful of homepage sections) and may
        // escape slashes, so they are decoded and searched in PHP.
        foreach (self::JSON_REFERENCES as $table => $column) {
            foreach (DB::table($table)->whereNotNull($column)->pluck($column) as $json) {
                if (in_array($path, $this->strings(json_decode((string) $json, true)), true)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @return array<int, string>
     */
    private function strings(mixed $value): array
    {
        if (is_string($value)) {
            return [$value];
        }

        if (! is_array($value)) {
            return [];
        }

        return array_merge(...array_map(fn (mixed $item): array => $this->strings($item), array_values($value)), ...[[]]);
    }
}
