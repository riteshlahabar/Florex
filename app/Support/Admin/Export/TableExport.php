<?php

declare(strict_types=1);

namespace App\Support\Admin\Export;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Turns rows into a download, in CSV, XLSX or XLS.
 *
 * CSV is **streamed**: rows are written to the output buffer as the cursor
 * yields them, so exporting every order does not need every order in memory.
 * XLSX and XLS cannot be - both need the whole sheet before the first byte is
 * written - so those two are gathered first and refused above ROW_LIMIT.
 *
 * The refusal happens **before** `streamDownload` is called, not inside the
 * callback. Once the callback runs the response headers are already on the
 * wire, so throwing there hands the browser a 200 and a truncated file it
 * happily offers to save - a spreadsheet that looks complete and is not. The
 * check must be the one thing that happens on the near side of the stream.
 */
class TableExport
{
    /**
     * Above this, XLSX/XLS are refused and the CSV button is the honest answer:
     * PhpSpreadsheet holds every cell, and an exhausted memory limit mid-write
     * produces exactly the half-written file described above.
     */
    public const ROW_LIMIT = 20000;

    /**
     * @param  array<int, string>  $headings
     * @param  iterable<int, array<int, string|int|float|null>>  $rows
     *
     * @throws ExportTooLargeException
     */
    public function download(
        string $filename,
        array $headings,
        iterable $rows,
        SpreadsheetFormat $format,
    ): StreamedResponse {
        $writer = $format->isStreamable()
            ? fn () => $this->streamCsv($headings, $rows)
            : $this->spreadsheetWriter($headings, $this->gather($rows), $format);

        return response()->streamDownload($writer, $filename.'.'.$format->value, [
            'Content-Type' => $format->mimeType(),
            // Without this a proxy can hand back a stale export, and an admin
            // who has just changed a filter downloads the previous one.
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * @param  iterable<int, array<int, string|int|float|null>>  $rows
     * @return array<int, array<int, string|int|float|null>>
     *
     * @throws ExportTooLargeException
     */
    private function gather(iterable $rows): array
    {
        $gathered = [];

        foreach ($rows as $row) {
            if (count($gathered) >= self::ROW_LIMIT) {
                throw new ExportTooLargeException(self::ROW_LIMIT);
            }

            $gathered[] = $row;
        }

        return $gathered;
    }

    /**
     * @param  array<int, string>  $headings
     * @param  iterable<int, array<int, string|int|float|null>>  $rows
     */
    private function streamCsv(array $headings, iterable $rows): void
    {
        $handle = fopen('php://output', 'wb');

        if ($handle === false) {
            return;
        }

        // Excel on Windows reads a CSV as the system codepage unless the file
        // declares UTF-8, which turns a rupee sign and every accented area
        // name into mojibake.
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, $headings);

        foreach ($rows as $row) {
            fputcsv($handle, SafeCell::row($row));
        }

        fclose($handle);
    }

    /**
     * @param  array<int, string>  $headings
     * @param  array<int, array<int, string|int|float|null>>  $rows
     * @return callable(): void
     */
    private function spreadsheetWriter(array $headings, array $rows, SpreadsheetFormat $format): callable
    {
        return function () use ($headings, $rows, $format): void {
            $spreadsheet = new Spreadsheet;
            $sheet = $spreadsheet->getActiveSheet();

            // Strict: compared loosely, a 0 equals null and its cell is left empty.
            $sheet->fromArray([$headings, ...array_map(SafeCell::row(...), $rows)], null, 'A1', true);
            $sheet->getStyle('A1:'.$sheet->getHighestColumn().'1')->getFont()->setBold(true);

            IOFactory::createWriter($spreadsheet, (string) $format->writer())->save('php://output');

            // PhpSpreadsheet holds every cell; without this the sheet stays in
            // memory for the rest of the request.
            $spreadsheet->disconnectWorksheets();
        };
    }
}
