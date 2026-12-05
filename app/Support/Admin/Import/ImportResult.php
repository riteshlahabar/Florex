<?php

declare(strict_types=1);

namespace App\Support\Admin\Import;

/**
 * What an import did, for the flash message.
 *
 * `$errors` holds at most TableImport::ERROR_LIMIT lines: a sheet with 4,000
 * bad rows needs its first few problems named, not a page of them.
 */
final readonly class ImportResult
{
    /**
     * @param  array<int, string>  $errors
     */
    public function __construct(
        public int $saved,
        public array $errors = [],
        public int $errorCount = 0,
    ) {}

    public function failed(): bool
    {
        return $this->errorCount > 0;
    }
}
