<?php

declare(strict_types=1);

namespace App\Support\Admin\Export;

use RuntimeException;

/**
 * Raised when an XLSX or XLS export would exceed TableExport::ROW_LIMIT.
 *
 * Deliberately not a silent truncation. The screen catches this and tells the
 * admin to narrow the filters or take the CSV, which both work; a file quietly
 * cut off at 20,000 rows is a wrong stock count someone acts on.
 */
class ExportTooLargeException extends RuntimeException
{
    public function __construct(public readonly int $limit)
    {
        parent::__construct(sprintf(
            'This export is larger than %s rows. Narrow the filters, or export as CSV, which has no limit.',
            number_format($limit)
        ));
    }
}
