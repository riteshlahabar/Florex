<?php

declare(strict_types=1);

namespace App\Support\Admin\Import;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Csv;
use RuntimeException;

/**
 * Reads the first sheet of a CSV, XLSX or XLS file into rows keyed by heading.
 *
 * The reader is chosen from the **extension the request validated**, never
 * from the file's own claim, and only those three readers exist here - so an
 * uploaded `.html` or `.ods` cannot pick some other PhpSpreadsheet reader.
 *
 * Cells are read as formatted text (`toArray(..., true, false)`): an XLSX
 * date or a PIN code typed as a number arrives as what the admin saw, not as
 * a float that has lost its leading zero.
 */
class SpreadsheetReader
{
    /**
     * Rows beyond this are refused before anything is saved. An import is
     * synchronous, and a 200,000-row sheet would hold a request for minutes.
     */
    public const ROW_LIMIT = 5000;

    private const READERS = ['csv' => 'Csv', 'xlsx' => 'Xlsx', 'xls' => 'Xls'];

    /**
     * @return array<int, array<string, string|null>> keyed by data-row number (2 = first under the heading)
     */
    public function read(string $path, string $extension): array
    {
        $type = self::READERS[strtolower($extension)] ?? null;

        if ($type === null) {
            throw new RuntimeException('Import files must be CSV, XLSX or XLS.');
        }

        $reader = IOFactory::createReader($type);
        $reader->setReadDataOnly(true);

        if ($reader instanceof Csv) {
            $reader->setInputEncoding('UTF-8');
        }

        // Counted from the file's index before load(): load() reads every
        // sheet into memory, so an oversized file must be refused first.
        $this->assertWithinRowLimit($reader->listWorksheetInfo($path));

        $sheet = $reader->load($path)->getActiveSheet();
        $cells = $sheet->toArray(null, true, false, false);

        if ($cells === []) {
            return [];
        }

        $headings = array_map(
            fn (mixed $heading): string => TableImport::key((string) $heading),
            array_shift($cells),
        );

        if (count($cells) > self::ROW_LIMIT) {
            throw self::tooManyRows();
        }

        $rows = [];

        foreach ($cells as $index => $line) {
            $row = [];

            foreach ($headings as $column => $heading) {
                if ($heading === '') {
                    continue;
                }

                $value = $line[$column] ?? null;
                $value = $value === null ? null : trim((string) $value);
                $row[$heading] = $value === '' ? null : $value;
            }

            // A blank line in the middle of a sheet is not a row to judge.
            if (array_filter($row, fn (?string $value): bool => $value !== null) === []) {
                continue;
            }

            $rows[$index + 2] = $row;
        }

        return $rows;
    }

    /**
     * Any sheet over the limit (plus its heading row) is refused: load()
     * would read every sheet, not only the one imported.
     *
     * @param  array<int, array{totalRows?: int|string}>  $sheets
     */
    private function assertWithinRowLimit(array $sheets): void
    {
        foreach ($sheets as $sheet) {
            if ((int) ($sheet['totalRows'] ?? 0) > self::ROW_LIMIT + 1) {
                throw self::tooManyRows();
            }
        }
    }

    private static function tooManyRows(): RuntimeException
    {
        return new RuntimeException(sprintf(
            'This file has more than %s rows. Split it and import each part.',
            number_format(self::ROW_LIMIT),
        ));
    }
}
