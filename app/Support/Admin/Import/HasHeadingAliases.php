<?php

declare(strict_types=1);

namespace App\Support\Admin\Import;

/**
 * An importer whose columns have been renamed, or whose heading says more than
 * its key. Files with either heading are read alike.
 */
interface HasHeadingAliases
{
    /**
     * `key in the file => key in rules()`, both as TableImport::key() writes them.
     *
     * @return array<string, string>
     */
    public function headingAliases(): array;
}
