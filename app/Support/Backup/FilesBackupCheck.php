<?php

declare(strict_types=1);

namespace App\Support\Backup;

use ZipArchive;

/**
 * Reads every file in an image backup and compares it with its checksum.
 */
final class FilesBackupCheck
{
    /**
     * @param  int|null  $expectedFiles  null when it is not known
     * @return string what was found, for the person who ran it
     *
     * @throws BackupException
     */
    public function handle(string $path, ?int $expectedFiles = null): string
    {
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::RDONLY | ZipArchive::CHECKCONS) !== true) {
            throw new BackupException('The image backup is damaged or cut off.');
        }

        $files = 0;

        try {
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $entry = $zip->statIndex($index);

                if ($entry === false || ! str_ends_with($entry['name'], '/')) {
                    $this->read($zip, $index, $entry);
                    $files++;
                }
            }
        } finally {
            $zip->close();
        }

        if ($expectedFiles !== null && $files !== $expectedFiles) {
            throw new BackupException("The image backup has {$files} of {$expectedFiles} files.");
        }

        return $files.' files';
    }

    /**
     * @param  array<string, mixed>|false  $entry
     */
    private function read(ZipArchive $zip, int $index, array|false $entry): void
    {
        $stream = $entry === false ? false : $zip->getStreamIndex($index);
        $hash = hash_init('crc32b');

        if ($stream !== false) {
            while (! feof($stream) && ($part = @fread($stream, 262144)) !== false && $part !== '') {
                hash_update($hash, $part);
            }

            fclose($stream);
        }

        // PHP can hand back the checksum as a negative number on 32-bit builds.
        if ($stream === false || hash_final($hash) !== sprintf('%08x', $entry['crc'] & 0xFFFFFFFF)) {
            throw new BackupException('An image in the backup is damaged.');
        }
    }
}
