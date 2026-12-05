<?php

declare(strict_types=1);

namespace App\Support\Admin;

/**
 * One column on an admin list screen.
 *
 * `$sortColumn` is the **database** column, kept separate from `$key` because
 * the key is what the row partial reads and those are not always the same: a
 * "Product" column renders `$row->product->name` and sorts on `products.name`.
 *
 * It is also the only string from a column definition that ever reaches a
 * query, which is what makes DataTable's allow-list meaningful: a sort
 * parameter arrives from the URL, is matched against these, and the matched
 * *definition's* column is what the repository is given. The request's own
 * string never gets there - interpolating it would be the SQL injection on the
 * security checklist.
 */
final readonly class Column
{
    public function __construct(
        public string $key,
        public string $label,
        public ?string $sortColumn = null,
        public bool $numeric = false,
        public bool $exported = true,
    ) {}

    public static function make(string $key, string $label): self
    {
        return new self($key, $label);
    }

    /**
     * The buttons column. Not sortable, and **not exported**: a spreadsheet
     * with an empty trailing column for every row is a column someone will
     * eventually try to read.
     */
    public static function actions(string $key = 'actions'): self
    {
        return new self($key, '', null, false, false);
    }

    /**
     * Sortable on `$column`, defaulting to the key itself.
     */
    public function sortable(?string $column = null): self
    {
        return new self($this->key, $this->label, $column ?? $this->key, $this->numeric, $this->exported);
    }

    /**
     * Right-aligned, for money and counts.
     */
    public function numeric(): self
    {
        return new self($this->key, $this->label, $this->sortColumn, true, $this->exported);
    }

    public function isSortable(): bool
    {
        return $this->sortColumn !== null;
    }
}
