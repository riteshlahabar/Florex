<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Support\Admin\DataTable;
use App\Support\Admin\TableQuery;
use Florex\Admin\Enums\AdminRole;
use Florex\Catalog\Http\Livewire\Admin\ColoursTable;
use Florex\Catalog\Models\Colour;
use Florex\Catalog\Repositories\Admin\ProductAdminRepository;
use Florex\Catalog\Repositories\Admin\SubCategoryAdminRepository;
use Florex\Catalog\Repositories\CategoryRepository;
use Florex\Catalog\Repositories\ColourRepository;
use Florex\Offers\Repositories\Admin\CouponAdminRepository;
use Florex\Offers\Repositories\Admin\OfferAdminRepository;
use Florex\Orders\Repositories\Admin\OrderAdminRepository;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/**
 * The shared table base, tested through the first screen built on it.
 *
 * Tested through a real screen rather than a fixture component on purpose: a
 * stub subclass would prove the base works against a table nobody ships, and
 * the thing worth knowing is that a screen declaring four methods gets the
 * whole standard in docs/05-admin/tables.md.
 *
 * The sorting tests matter most. `$sort` arrives from the URL, and the base
 * never passes it on - it matches the string against the screen's own columns
 * and hands the repository the matched *definition's* column. The guard below
 * tries a column name that exists in the table but is not declared sortable,
 * and a name that is not a column at all.
 */
class DataTableTest extends AdminTestCase
{
    public function test_the_list_pages_server_side_rather_than_slicing(): void
    {
        Colour::factory()->count(30)->create();

        Livewire::actingAs($this->admin(AdminRole::Manager))
            ->test(ColoursTable::class)
            ->assertViewHas('rows', fn ($rows): bool => $rows->total() === 30
                // The page is what reaches the view: 30 rows in the table, 25
                // hydrated. A client-side slice would hydrate all 30.
                && $rows->count() === DataTable::PER_PAGE_DEFAULT);
    }

    public function test_search_narrows_the_list_and_returns_to_the_first_page(): void
    {
        Colour::factory()->count(30)->create();
        Colour::factory()->create(['name' => 'Marigold Yellow', 'slug' => 'marigold-yellow']);

        Livewire::actingAs($this->admin(AdminRole::Manager))
            ->test(ColoursTable::class)
            ->call('gotoPage', 2)
            ->set('search', 'Marigold')
            // Page 2 of a one-page result renders an empty table, which reads
            // as "no matches" for a search that has one. The page lives in
            // Livewire's own `paginators` bag, not in a `$page` property.
            ->assertSet('paginators.page', 1)
            ->assertViewHas('rows', fn ($rows): bool => $rows->total() === 1);
    }

    public function test_a_sortable_column_sorts_and_clicking_it_again_reverses(): void
    {
        Colour::factory()->create(['name' => 'Alpha']);
        Colour::factory()->create(['name' => 'Omega']);

        $component = Livewire::actingAs($this->admin(AdminRole::Manager))
            ->test(ColoursTable::class)
            ->call('sortBy', 'name');

        $component->assertSet('sort', 'name')
            ->assertSet('direction', 'asc')
            ->assertViewHas('rows', fn ($rows): bool => $rows->first()->name === 'Alpha');

        $component->call('sortBy', 'name')
            ->assertSet('direction', 'desc')
            ->assertViewHas('rows', fn ($rows): bool => $rows->first()->name === 'Omega');
    }

    /**
     * A real column that the screen did not declare sortable.
     *
     * `colours.created_at` exists, so a repository handed this string would
     * sort happily and nothing would look wrong - which is why the allow-list
     * has to be checked rather than assumed.
     */
    public function test_a_column_the_screen_did_not_declare_sortable_is_ignored(): void
    {
        Colour::factory()->count(2)->create();

        Livewire::actingAs($this->admin(AdminRole::Manager))
            ->test(ColoursTable::class)
            ->call('sortBy', 'created_at')
            ->assertSet('sort', '')
            ->assertViewHas('tableQuery', fn (TableQuery $query): bool => $query->sortColumn === null);
    }

    /**
     * The injection shape: a sort parameter that is not a column at all.
     *
     * Arrives through #[Url], so it is **set** rather than called - a
     * hand-edited URL never goes through sortBy().
     *
     * The assertion is on the column the component resolved, not on the
     * absence of an error, and the difference is the whole test. Written the
     * obvious way - "the page still renders 2 rows" - it stays green against a
     * component that passes the request's string straight to `orderBy()`,
     * because SQLite reads an unknown double-quoted identifier as a **string
     * literal** rather than erroring, so the query sorts by a constant and
     * returns every row. Verified by bypassing the allow-list: the renders-fine
     * version of this test passed, this one failed. On MySQL the same bypass is
     * a 500 - so the obvious test would also have been green in CI and red in
     * production.
     */
    public function test_a_sort_parameter_that_is_not_a_column_cannot_reach_the_query(): void
    {
        Colour::factory()->count(2)->create();

        Livewire::actingAs($this->admin(AdminRole::Manager))
            ->test(ColoursTable::class)
            ->set('sort', 'name) --')
            ->assertViewHas('tableQuery', fn (TableQuery $query): bool => $query->sortColumn === null)
            // And the screen still works, on its own order.
            ->assertViewHas('rows', fn ($rows): bool => $rows->total() === 2);
    }

    public function test_per_page_is_capped(): void
    {
        Colour::factory()->count(3)->create();

        Livewire::actingAs($this->admin(AdminRole::Manager))
            ->test(ColoursTable::class)
            // `?per=100000` is a one-request denial of service otherwise.
            ->set('perPage', 100000)
            ->assertViewHas('tableQuery', fn ($query): bool => $query->perPage === DataTable::PER_PAGE_MAX);
    }

    public function test_an_empty_screen_says_what_it_is_for_and_a_filtered_miss_does_not(): void
    {
        $component = Livewire::actingAs($this->admin(AdminRole::Manager))
            ->test(ColoursTable::class);

        // Nothing at all: the screen explains itself.
        $component->assertSee('No colours yet')
            ->assertDontSee('Nothing matches that search');

        // A search that misses is a different screen - telling someone who has
        // just searched "add your first colour" invites a duplicate.
        $component->set('search', 'nothing-like-this')
            ->assertSee('Nothing matches that search')
            ->assertDontSee('No colours yet');
    }

    public function test_export_hands_back_a_file_for_each_required_format(): void
    {
        Colour::factory()->create(['name' => 'Marigold Yellow']);

        foreach (['csv', 'xlsx', 'xls'] as $format) {
            Livewire::actingAs($this->admin(AdminRole::Manager))
                ->test(ColoursTable::class)
                ->call('export', $format)
                ->assertFileDownloaded();
        }
    }

    /**
     * An export is of what is on screen, not of the page the admin is on.
     *
     * Exporting one page is the bug nobody notices until a client opens the
     * file and finds 25 of their 400 products.
     */
    public function test_export_respects_the_filters_and_not_the_page_size(): void
    {
        Colour::factory()->count(30)->create();
        Colour::factory()->create(['name' => 'Marigold Yellow']);

        $csv = $this->exportedCsv(fn () => Livewire::actingAs($this->admin(AdminRole::Manager))
            ->test(ColoursTable::class));

        // 31 colours and a heading row, from a screen showing 25.
        $this->assertSame(32, count(array_filter(explode("\n", trim($csv)))));

        $filtered = $this->exportedCsv(fn () => Livewire::actingAs($this->admin(AdminRole::Manager))
            ->test(ColoursTable::class)
            ->set('search', 'Marigold'));

        $this->assertStringContainsString('Marigold Yellow', $filtered);
        $this->assertSame(2, count(array_filter(explode("\n", trim($filtered)))));
    }

    public function test_the_export_has_no_column_for_the_buttons(): void
    {
        Colour::factory()->create(['name' => 'Marigold Yellow']);

        $csv = $this->exportedCsv(fn () => Livewire::actingAs($this->admin(AdminRole::Manager))
            ->test(ColoursTable::class));

        [$headings] = array_map('str_getcsv', array_filter(explode("\n", trim($csv))));

        // Five data columns; the actions column is declared Column::actions()
        // and an empty trailing column is one someone eventually tries to read.
        $this->assertSame(['Colour', 'Slug', 'Hex', 'Order', 'Status'], array_map('trim', $headings));
    }

    /**
     * The CSV a component hands back, with its UTF-8 byte-order mark removed.
     *
     * The BOM is deliberate in the file - without it Excel on Windows reads a
     * rupee sign as mojibake - but it is three bytes glued to the first
     * heading, and `trim()` does not remove it, so a heading assertion that
     * ignores it fails on a file that is correct.
     *
     * @param  callable(): Testable  $component
     */
    private function exportedCsv(callable $component): string
    {
        $download = $component()->call('export', 'csv')->assertFileDownloaded();

        $content = (string) base64_decode(
            (string) data_get($download->effects, 'download.content'),
            true
        );

        return (string) preg_replace('/^\xEF\xBB\xBF/', '', $content);
    }

    public function test_the_bottom_bar_holds_per_page_and_the_count_even_on_one_page(): void
    {
        Colour::factory()->count(3)->create();

        Livewire::actingAs($this->admin(AdminRole::Manager))
            ->test(ColoursTable::class)
            ->assertSeeInOrder(['</table>', 'Per page', 'Showing 1 to 3 of 3'], false)
            ->assertDontSee('Next page');
    }

    public function test_changing_per_page_returns_to_page_one_and_keeps_the_rest(): void
    {
        Colour::factory()->count(60)->create(['name' => 'Rose', 'is_active' => true]);

        Livewire::actingAs($this->admin(AdminRole::Manager))
            ->test(ColoursTable::class)
            ->set('search', 'Rose')
            ->set('filters.status', 'active')
            ->call('sortBy', 'name')
            ->call('gotoPage', 3)
            ->assertSee('Showing 51 to 60 of 60')
            ->set('perPage', 50)
            ->assertSet('paginators.page', 1)
            ->assertSee('Showing 1 to 50 of 60')
            ->call('nextPage')
            ->assertSee('Showing 51 to 60 of 60')
            ->assertSet('perPage', 50)
            ->assertSet('search', 'Rose')
            ->assertSet('filters.status', 'active')
            ->assertSet('sort', 'name');
    }

    public function test_a_page_past_the_end_shows_the_last_page(): void
    {
        Colour::factory()->count(30)->create();

        Livewire::withQueryParams(['page' => 9])
            ->actingAs($this->admin(AdminRole::Manager))
            ->test(ColoursTable::class)
            ->assertSet('paginators.page', 2)
            ->assertSee('Showing 26 to 30 of 30');
    }

    /**
     * Rows tying on the sort need a fixed order, or MySQL may repeat one on
     * the next page and skip another.
     */
    public function test_every_sorted_list_breaks_ties_on_the_id(): void
    {
        $query = new TableQuery(sortColumn: 'created_at');

        foreach ([
            ProductAdminRepository::class, CategoryRepository::class, ColourRepository::class,
            SubCategoryAdminRepository::class,
            CouponAdminRepository::class, OfferAdminRepository::class, OrderAdminRepository::class,
        ] as $source) {
            DB::enableQueryLog();
            DB::flushQueryLog();
            app($source)->cursorForTable($query)->all();

            $this->assertMatchesRegularExpression('/order by .*"id" asc$/', DB::getQueryLog()[0]['query'], $source);
        }
    }
}
