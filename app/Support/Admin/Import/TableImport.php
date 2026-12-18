<?php

declare(strict_types=1);

namespace App\Support\Admin\Import;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Throwable;

/**
 * Runs an import: read, validate every row, then save every row.
 *
 * **All or nothing.** Every row is validated before the first is saved, and
 * the saves share one transaction. A sheet that half-imports - rows 2 to 340
 * in, 341 refused - leaves the admin fixing a file against a catalogue that
 * already holds part of it, and re-importing it then updates some rows twice.
 */
class TableImport
{
    public const ERROR_LIMIT = 15;

    public function __construct(private readonly SpreadsheetReader $reader) {}

    /**
     * "In the menu" -> "in_the_menu". The same normalisation is applied to the
     * importer's headings and to the file's, so case and spacing never matter.
     */
    public static function key(string $heading): string
    {
        return Str::of($heading)->replace("\xEF\xBB\xBF", '')->trim()->lower()->snake()
            ->replaceMatches('/[^a-z0-9_]+/', '_')->replaceMatches('/_+/', '_')->trim('_')->value();
    }

    public function run(RowImporter $importer, string $path, string $extension): ImportResult
    {
        try {
            $rows = $this->reader->read($path, $extension);
        } catch (Throwable $unreadable) {
            return new ImportResult(0, [$this->readError($unreadable)], 1);
        }

        if ($rows === []) {
            return new ImportResult(0, ['The file has a heading row but no rows under it.'], 1);
        }

        $rows = $this->withRuleKeys($importer, $rows);
        $errors = [];
        $errorCount = 0;

        foreach ($rows as $line => $row) {
            $validator = Validator::make($row, $importer->rules(), $importer->messages());

            if ($validator->fails()) {
                $errorCount++;

                if (count($errors) < self::ERROR_LIMIT) {
                    $errors[] = "Row {$line}: ".implode(' ', $validator->errors()->all());
                }
            }
        }

        if ($errorCount > 0) {
            return new ImportResult(0, $errors, $errorCount);
        }

        DB::transaction(function () use ($importer, $rows): void {
            foreach ($rows as $row) {
                $importer->save($row);
            }
        });

        return new ImportResult(count($rows));
    }

    /**
     * @param  array<int, array<string, string|null>>  $rows
     * @return array<int, array<string, string|null>>
     */
    private function withRuleKeys(RowImporter $importer, array $rows): array
    {
        if (! $importer instanceof HasHeadingAliases) {
            return $rows;
        }

        $aliases = $importer->headingAliases();

        return array_map(fn (array $row): array => array_combine(
            array_map(fn (string $key): string => $aliases[$key] ?? $key, array_keys($row)),
            $row,
        ), $rows);
    }

    private function readError(Throwable $unreadable): string
    {
        // Our own messages are written for the admin; a library's are not.
        return $unreadable instanceof \RuntimeException && ! str_contains($unreadable::class, 'PhpOffice')
            ? $unreadable->getMessage()
            : 'That file could not be read as a spreadsheet. Save it as CSV, XLSX or XLS and try again.';
    }
}
