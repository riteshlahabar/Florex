<?php

declare(strict_types=1);

namespace App\Support\Admin\Contracts;

use App\Support\Admin\TableQuery;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\LazyCollection;

/**
 * A Repository that can feed an admin list screen.
 *
 * Implemented by Repositories, never by a component: the global standard keeps
 * every query in a Repository, and a Livewire component that builds its own
 * Eloquent query is the usual way that rule quietly dies in an admin panel.
 *
 * Two readers of the same filters on purpose. The screen pages; the export
 * walks the whole result with a cursor. Sharing one method would mean either
 * exporting a single page - which is the bug nobody notices until a client
 * opens the file - or paginating with `->get()` and loading a product table
 * into memory to show 25 rows.
 */
interface TableSource
{
    /**
     * One page, in the screen's order.
     *
     * @return LengthAwarePaginator<int, mixed>
     */
    public function paginateForTable(TableQuery $query): LengthAwarePaginator;

    /**
     * Every row the same filters match, lazily.
     *
     * `$query->perPage` is ignored here: an export respects the **filters** on
     * screen, not the page size, so what comes out is what the admin is
     * looking at rather than the 25 rows they happen to be on.
     *
     * @return LazyCollection<int, mixed>
     */
    public function cursorForTable(TableQuery $query): LazyCollection;
}
