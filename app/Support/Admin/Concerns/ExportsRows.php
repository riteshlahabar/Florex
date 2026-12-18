<?php

declare(strict_types=1);

namespace App\Support\Admin\Concerns;

use App\Support\Admin\Column;
use App\Support\Admin\Export\ExportTooLargeException;
use App\Support\Admin\Export\SpreadsheetFormat;
use App\Support\Admin\Export\TableExport;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The export half of a DataTable, split out because it is its own
 * responsibility - and because the two together put the base class over the
 * project's 300-line limit.
 *
 * Required on every list screen, per the global standard. The screen supplies
 * `exportRow()`; everything about files, formats and limits is here.
 */
trait ExportsRows
{
    /**
     * One model as a row of export cells, in the order of `exportHeadings()`.
     *
     * Formatting lives on the screen rather than in the repository: paise
     * become rupees and timestamps become dd-mm-yyyy, which is presentation,
     * and a repository returning formatted strings is no use to anything else.
     *
     * @return array<int, string|int|float|null>
     */
    abstract protected function exportRow(mixed $row): array;

    /**
     * Export respects the filters on screen, not the page: what comes out is
     * what the admin is looking at.
     */
    public function export(string $format): ?StreamedResponse
    {
        if (! $this->exportable()) {
            return null;
        }

        $chosen = SpreadsheetFormat::tryFrom($format);

        if (! $chosen instanceof SpreadsheetFormat) {
            // An unknown format can only come from a tampered payload. There
            // is nothing to tell the admin and nothing to export.
            return null;
        }

        $rows = $this->source()
            ->cursorForTable($this->tableQuery())
            ->map(fn (mixed $row): array => $this->exportRow($row));

        try {
            return app(TableExport::class)->download(
                $this->exportFilename(),
                $this->exportHeadings(),
                $rows,
                $chosen,
            );
        } catch (ExportTooLargeException $tooLarge) {
            // Said on the screen rather than thrown at the admin: both CSV and
            // a narrower filter work, and the message names both.
            session()->flash('status', $tooLarge->getMessage());

            return null;
        }
    }

    /**
     * Whether this screen offers export at all. A screen the owner has made
     * import-only turns it off; the buttons then do not render and a
     * crafted call exports nothing.
     */
    protected function exportable(): bool
    {
        return true;
    }

    /**
     * The labels of the exported columns, in order.
     *
     * A buttons column is skipped - `Column::actions()` says so - because an
     * empty trailing column in a spreadsheet is a column someone eventually
     * tries to read. A screen overrides this when its export carries more than
     * the screen shows.
     *
     * @return array<int, string>
     */
    protected function exportHeadings(): array
    {
        return array_values(array_map(
            fn (Column $column): string => $column->label,
            array_filter($this->columns(), fn (Column $column): bool => $column->exported)
        ));
    }

    /**
     * A name a person can read, e.g. `florex-products-18-12-2026` (the
     * extension is added by the format): the screen's class name without
     * "Table", in words, and today's date in dd-mm-yyyy.
     */
    protected function exportFilename(): string
    {
        $name = Str::kebab(Str::beforeLast(class_basename(static::class), 'Table'));

        return 'florex-'.$name.'-'.now()->format('d-m-Y');
    }
}
