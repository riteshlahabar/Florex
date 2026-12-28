<?php

declare(strict_types=1);

namespace App\Support\Backup;

/**
 * Reads a database backup from start to end: undamaged (gzip's own checksum),
 * finished (mysqldump's last line) and with every table in it.
 */
final class DatabaseBackupCheck
{
    private const LAST_LINE = '-- Dump completed';

    private const CHUNK_BYTES = 262144;

    /**
     * @param  array<int, string>  $expectedTables  empty when they are not known
     * @return string what was found, for the person who ran it
     *
     * @throws BackupException
     */
    public function handle(string $path, array $expectedTables = []): string
    {
        $file = @fopen($path, 'rb');

        if ($file === false) {
            throw new BackupException('The database backup could not be opened.');
        }

        try {
            [$tables, $ending] = $this->read($file);
        } finally {
            fclose($file);
        }

        if (! str_contains($ending, self::LAST_LINE)) {
            throw new BackupException('The database backup stops part way.');
        }

        $missing = array_diff($expectedTables, $tables);

        if ($tables === [] || $missing !== []) {
            throw new BackupException($tables === []
                ? 'The database backup has no tables in it.'
                : 'The database backup misses tables: '.implode(', ', array_slice($missing, 0, 5)).'.');
        }

        return count($tables).' tables';
    }

    /**
     * @param  resource  $file
     * @return array{0: array<int, string>, 1: string} the tables created, and the last part of the text
     */
    private function read($file): array
    {
        $gzip = inflate_init(ZLIB_ENCODING_GZIP);
        $tables = [];
        $line = '';
        $ending = '';

        while (! feof($file)) {
            $text = @inflate_add($gzip, (string) fread($file, self::CHUNK_BYTES));

            if ($text === false) {
                throw new BackupException('The database backup is damaged.');
            }

            $ending = substr($ending.$text, -200);
            $line .= $text;
            $end = strrpos($line, "\n");

            if ($end !== false) {
                // Line breaks inside the data are written as \n, so a real line
                // that starts like this is always a table.
                preg_match_all('/^CREATE TABLE `([^`]+)`/m', substr($line, 0, $end), $found);
                array_push($tables, ...$found[1]);
                $line = substr($line, $end + 1);
            }
        }

        if (inflate_get_status($gzip) !== ZLIB_STREAM_END) {
            throw new BackupException('The database backup is cut off.');
        }

        return [$tables, $ending];
    }
}
