<?php

declare(strict_types=1);

namespace App\Support\Admin\Export;

/**
 * The three formats every list screen must export, per the global standard.
 *
 * XLS is the 1997 BIFF8 binary format, not an alias for XLSX. It is on the list
 * because the client's existing stock and PIN-code sheets are .xls, and an
 * "XLS" button that hands back an XLSX file under an .xls name opens with a
 * format-mismatch warning in Excel - which staff read as a corrupt file.
 */
enum SpreadsheetFormat: string
{
    case Csv = 'csv';
    case Xlsx = 'xlsx';
    case Xls = 'xls';

    public function label(): string
    {
        return strtoupper($this->value);
    }

    public function mimeType(): string
    {
        return match ($this) {
            self::Csv => 'text/csv',
            self::Xlsx => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            self::Xls => 'application/vnd.ms-excel',
        };
    }

    /**
     * PhpSpreadsheet's writer name. CSV does not use one - it is streamed row
     * by row, so a large export never holds the sheet in memory.
     */
    public function writer(): ?string
    {
        return match ($this) {
            self::Csv => null,
            self::Xlsx => 'Xlsx',
            self::Xls => 'Xls',
        };
    }

    public function isStreamable(): bool
    {
        return $this === self::Csv;
    }
}
