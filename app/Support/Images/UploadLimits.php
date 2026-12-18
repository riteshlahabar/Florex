<?php

declare(strict_types=1);

namespace App\Support\Images;

/**
 * What PHP itself allows in one request, for the browser-side photo check
 * (public/admin/js/image-upload.js) and the oversized-form message.
 *
 * PHP drops a file over `upload_max_filesize`, and the whole form over
 * `post_max_size`, before Laravel sees either. The browser is told both limits
 * so it can keep under them.
 */
final class UploadLimits
{
    /** The most one image may weigh: our own rule, or PHP's when it is lower. */
    public static function imageBytes(): int
    {
        $limits = array_filter([
            ImageStore::MAX_KILOBYTES * 1024,
            self::iniBytes('upload_max_filesize'),
            self::formBytes(),
        ]);

        return min($limits);
    }

    /** The most one whole form may weigh. 0 means PHP sets no limit. */
    public static function formBytes(): int
    {
        return self::iniBytes('post_max_size');
    }

    /**
     * The most files one form may carry. PHP silently drops any beyond its
     * limit, so this is one less: a form that reaches PHP's limit is refused.
     */
    public static function files(): int
    {
        return max(0, (int) ini_get('max_file_uploads') - 1);
    }

    private static function iniBytes(string $setting): int
    {
        return max(0, ini_parse_quantity((string) ini_get($setting)));
    }
}
