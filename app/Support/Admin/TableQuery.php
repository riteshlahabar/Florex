<?php

declare(strict_types=1);

namespace App\Support\Admin;

/**
 * What a list screen is asking its repository for.
 *
 * The seam between the Livewire component and the Repository. Without it every
 * table repository method grows the same four parameters plus a filter bag, and
 * the component ends up passing them positionally - which is how a screen
 * eventually hands `$direction` where `$search` belongs.
 *
 * By the time one of these exists the sort column has already been matched
 * against the screen's own Column list, so `$sortColumn` is a name from code,
 * never a string from the request.
 */
final readonly class TableQuery
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function __construct(
        public string $search = '',
        public ?string $sortColumn = null,
        public string $sortDirection = 'asc',
        public int $perPage = 25,
        public array $filters = [],
    ) {}

    public function hasSearch(): bool
    {
        return trim($this->search) !== '';
    }

    public function searchTerm(): string
    {
        return trim($this->search);
    }

    /**
     * A filter's value, or null when it was left on "any".
     *
     * An empty string is the HTML for "no choice made" on a `<select>`, and a
     * filter that treats it as a value silently returns zero rows.
     */
    public function filter(string $key): mixed
    {
        $value = $this->filters[$key] ?? null;

        return $value === '' ? null : $value;
    }

    public function hasFilters(): bool
    {
        foreach ($this->filters as $value) {
            if ($value !== '' && $value !== null) {
                return true;
            }
        }

        return false;
    }

    /**
     * True when nothing is narrowing the list - which is what tells an empty
     * result apart from a filter that matched nothing. "No products yet, add
     * one" and "no products match that search" are different screens.
     */
    public function isUnfiltered(): bool
    {
        return ! $this->hasSearch() && ! $this->hasFilters();
    }
}
