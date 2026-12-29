<?php

declare(strict_types=1);

namespace App\Support\Admin;

use App\Support\Admin\Concerns\ExportsRows;
use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\Export\SpreadsheetFormat;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Every admin list screen, once.
 *
 * `docs/05-admin/tables.md` is not per-screen discretion: highlighted header,
 * **server-side** pagination, sortable columns, search, a real empty state and
 * CSV/XLSX/XLS export on every list. Written per screen that is eleven chances
 * to forget one; written here it is one place, and a screen declares what it
 * holds rather than how a table behaves.
 *
 * A subclass supplies four things and **no query**:
 *
 *   columns()    the column list, which is also the sort allow-list
 *   source()     the Repository, as a TableSource
 *   exportRow()  one model to one row of cells
 *   rowView()    the Blade partial for one `<tr>`
 *
 * **Sorting safety.** `$sort` arrives from the URL and is never passed on: it
 * is matched against this screen's own columns, and the matched *definition's*
 * `sortColumn` is what reaches the repository. An unknown sort falls back to
 * the screen's default, so a hand-edited URL can neither reach the query nor
 * error.
 *
 * **Pagination** is server-side always, capped at PER_PAGE_MAX. A client-side
 * slice of the products table is how an admin panel becomes unusable three
 * months after launch.
 */
abstract class DataTable extends Component
{
    use ExportsRows, WithPagination;

    /**
     * The URL is the state, so a filtered list is a link staff can send each
     * other and a refresh does not reset the screen - which also makes the
     * export, which reads the same state, reproducible.
     */
    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $sort = '';

    #[Url(except: 'asc')]
    public string $direction = 'asc';

    #[Url(as: 'per', except: self::PER_PAGE_DEFAULT)]
    public int $perPage = self::PER_PAGE_DEFAULT;

    /**
     * Declared by the screen; see `filterOptions()`.
     *
     * @var array<string, mixed>
     */
    #[Url]
    public array $filters = [];

    public const PER_PAGE_DEFAULT = 25;

    /**
     * Capped, and not out of politeness: `?per=100000` is a one-request denial
     * of service against the panel.
     */
    public const PER_PAGE_MAX = 100;

    /**
     * @var array<int, int>
     */
    public const PER_PAGE_CHOICES = [25, 50, 100];

    /**
     * The screen's columns, in display order. Also the sort allow-list.
     *
     * @return array<int, Column>
     */
    abstract protected function columns(): array;

    /**
     * The Repository behind this screen. No query belongs in a component.
     */
    abstract protected function source(): TableSource;

    /**
     * Blade partial rendering one `<tr>`, given `$row` and `$columns`.
     */
    abstract protected function rowView(): string;

    /**
     * What this screen is for, shown when it holds nothing at all - not *No
     * records found*. Someone arriving at an empty screen should be told what
     * it does.
     */
    abstract protected function emptyMessage(): string;

    public function mount(): void
    {
        $this->filters = array_merge($this->defaultFilters(), $this->filters);
    }

    public function render(): View
    {
        $query = $this->tableQuery();
        $rows = $this->source()->paginateForTable($query);

        // The last row of the last page was just dealt with, or the link is
        // old: show the last page there is, not an empty table.
        if ($rows->isEmpty() && $rows->total() > 0) {
            $this->setPage($rows->lastPage());
            $rows = $this->source()->paginateForTable($query);
        }

        return view('admin.tables.shell', [
            'rows' => $rows,
            'columns' => $this->columns(),
            'rowView' => $this->rowView(),
            'tableQuery' => $query,
            'filterOptions' => $this->filterOptions(),
            'emptyMessage' => $this->emptyMessage(),
            'searchPlaceholder' => $this->searchPlaceholder(),
            'sortKey' => $this->resolvedSortKey(),
            'formats' => $this->exportable() ? SpreadsheetFormat::cases() : [],
        ]);
    }

    public function sortBy(string $key): void
    {
        $column = $this->sortableColumn($key);

        // Not a sortable column on this screen: ignore it rather than sort on
        // whatever the caller named.
        if (! $column instanceof Column) {
            return;
        }

        if ($this->sort === $column->key) {
            $this->direction = $this->direction === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sort = $column->key;
            $this->direction = 'asc';
        }

        $this->resetPage();
    }

    /**
     * Anything that narrows the list goes back to page 1. Staying on page 4 of
     * a result that now has two renders an empty table, which reads as "no
     * matches" for a search that has plenty.
     */
    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilters(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    /**
     * Sort column for a screen given none - the repository's own order.
     */
    protected function defaultSort(): ?string
    {
        return null;
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultFilters(): array
    {
        return [];
    }

    /**
     * Filter controls, as `key => ['label' => ..., 'options' => [value => label]]`
     * for a dropdown. A typed one has `'type' => 'date'` (dd-mm-yyyy) or
     * `'pincode'` instead of options; the repository ignores what it cannot read.
     * `'required' => true` leaves "Any" out: one of the options is always on.
     *
     * @return array<string, array{label: string, type?: string, required?: bool, options?: array<int|string, string>}>
     */
    protected function filterOptions(): array
    {
        return [];
    }

    /**
     * What the search box looks through; '' for a screen without one.
     */
    protected function searchPlaceholder(): string
    {
        return 'Search';
    }

    protected function tableQuery(): TableQuery
    {
        $column = $this->sortableColumn($this->sort);

        return new TableQuery(
            search: $this->search,
            // The *definition's* column, never `$this->sort`.
            sortColumn: $column?->sortColumn ?? $this->defaultSort(),
            sortDirection: $this->direction === 'desc' ? 'desc' : 'asc',
            perPage: $this->resolvedPerPage(),
            filters: $this->filters,
        );
    }

    /**
     * The header currently showing a sort arrow - '' on the default order, so
     * no header claims a sort nobody asked for.
     */
    protected function resolvedSortKey(): string
    {
        return $this->sortableColumn($this->sort)?->key ?? '';
    }

    private function resolvedPerPage(): int
    {
        return in_array($this->perPage, self::PER_PAGE_CHOICES, true)
            ? $this->perPage
            : min(max($this->perPage, 1), self::PER_PAGE_MAX);
    }

    private function sortableColumn(string $key): ?Column
    {
        if ($key === '') {
            return null;
        }

        foreach ($this->columns() as $column) {
            if ($column->key === $key && $column->isSortable()) {
                return $column;
            }
        }

        return null;
    }
}
