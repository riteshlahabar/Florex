<?php

declare(strict_types=1);

namespace App\Support\Backup;

use App\Support\Images\ImageStore;
use FilesystemIterator;
use Illuminate\Support\Facades\Storage;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use ZipArchive;

/**
 * Every uploaded image in one zip, under `uploads/`, so it unpacks straight
 * into public/.
 */
class UploadsArchive
{
    /**
     * @return int how many files went in
     *
     * @throws BackupException
     */
    public function write(string $target): int
    {
        $root = rtrim(str_replace('\\', '/', Storage::disk(ImageStore::DISK)->path('')), '/');

        if (! is_dir($root)) {
            throw new BackupException('The folder with the uploaded images was not found.');
        }

        $zip = new ZipArchive;

        if ($zip->open($target, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new BackupException('The image backup file could not be created.');
        }

        // Also keeps a shop without images from making no file at all.
        $zip->addEmptyDir(rtrim(ImageStore::PUBLIC_PREFIX, '/'));

        $count = 0;
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));

        /** @var SplFileInfo $file */
        foreach ($files as $file) {
            if (! $file->isFile() || $file->isLink()) {
                continue;
            }

            $path = str_replace('\\', '/', $file->getPathname());

            if (! $zip->addFile($path, ImageStore::PUBLIC_PREFIX.substr($path, strlen($root) + 1))) {
                throw new BackupException('An uploaded image could not be read.');
            }

            // Images are compressed already; doing it again only costs time.
            $zip->setCompressionIndex($zip->lastId, ZipArchive::CM_STORE);
            $count++;
        }

        // The files are read and written here, not above.
        if (! @$zip->close()) {
            throw new BackupException('The image backup could not be written. The disk may be full, or an image was deleted meanwhile.');
        }

        return $count;
    }
}
