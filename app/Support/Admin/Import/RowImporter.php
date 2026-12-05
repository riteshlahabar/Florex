<?php

declare(strict_types=1);

namespace App\Support\Admin\Import;

/**
 * One list screen's import: what a spreadsheet row must hold and how a valid
 * row is saved.
 *
 * The headings are deliberately the screen's **export** headings, so the
 * round trip the client actually uses works: export, edit in Excel, import the
 * same file back. A heading the file does not carry is simply absent from the
 * row, which the rules then judge.
 *
 * `save()` receives a row that has already passed `rules()`, keyed by
 * `TableImport::key()` of each heading, and must go through the same Action
 * the screen's form uses - an import is a batch of form submissions, not a
 * side door around the business rules or the cache invalidation.
 */
interface RowImporter
{
    /**
     * The headings an import file carries, in order - shown on the form.
     *
     * @return array<int, string>
     */
    public function headings(): array;

    /**
     * Validation per row, keyed by the normalised heading.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array;

    /**
     * Field-specific messages, as a Form Request's `messages()`.
     *
     * @return array<string, string>
     */
    public function messages(): array;

    /**
     * Persist one valid row, creating or updating by its natural key.
     *
     * @param  array<string, mixed>  $row
     */
    public function save(array $row): void;
}
