<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Support\Admin\Import\SpreadsheetReader;
use App\Support\Admin\TableQuery;
use App\Support\Rules\SafeLink;
use Florex\Customers\Models\User;
use Florex\Customers\Repositories\Admin\CustomerAdminRepository;
use Florex\Offers\Models\Coupon;
use Florex\Offers\Repositories\Admin\CouponAdminRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Validator;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;
use Tests\Feature\Admin\AdminTestCase;

/**
 * L1, L4, L5, L7: admin sign-in, admin-typed links, imports and searches.
 */
class InputHardeningTest extends AdminTestCase
{
    public function test_admin_login_is_capped_per_email_across_many_ips(): void
    {
        foreach (range(1, 20) as $i) {
            $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.{$i}"])
                ->post(route('admin.login.attempt'), ['email' => 'owner@florex.test', 'password' => 'wrong'])
                ->assertStatus(302);
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.1'])
            ->post(route('admin.login.attempt'), ['email' => 'Owner@florex.test', 'password' => 'wrong'])
            ->assertStatus(429);

        // Another account is unaffected.
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.2'])
            ->post(route('admin.login.attempt'), ['email' => 'staff@florex.test', 'password' => 'wrong'])
            ->assertStatus(302);
    }

    public function test_links_that_leave_the_site_in_disguise_are_refused(): void
    {
        foreach (['/\\evil.com', '\\\\evil.com', '//evil.com', "/\t/evil.com", '/ /evil.com', 'javascript:alert(1)', 'https://x.test/a\\b'] as $link) {
            $this->assertTrue($this->linkFails($link), "Accepted: {$link}");
        }

        foreach (['/shop', '/shop?colour=red#top', '#faq', 'https://florex.in/offers'] as $link) {
            $this->assertFalse($this->linkFails($link), "Refused: {$link}");
        }
    }

    public function test_an_oversized_sheet_is_refused_before_the_workbook_is_loaded(): void
    {
        // The imported (active) sheet is tiny; a hidden second sheet is not.
        // load() would read it all, so the size check must come first.
        $book = new Spreadsheet;
        $book->getActiveSheet()->fromArray([['name'], ['Roses']]);
        $big = $book->createSheet();
        $big->fromArray(array_map(fn (int $i): array => ["row {$i}"], range(1, SpreadsheetReader::ROW_LIMIT + 2)));
        $book->setActiveSheetIndex(0);

        $path = tempnam(sys_get_temp_dir(), 'florex').'.xlsx';
        (new Xlsx($book))->save($path);

        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('more than 5,000 rows');
            (new SpreadsheetReader)->read($path, 'xlsx');
        } finally {
            @unlink($path);
        }
    }

    public function test_search_wildcards_are_matched_literally(): void
    {
        User::factory()->create(['name' => 'Asha 50% off']);
        User::factory()->create(['name' => 'Asha 500']);
        User::factory()->create(['name' => 'Ravi_Patil']);
        User::factory()->create(['name' => 'RaviXPatil']);

        $customers = app(CustomerAdminRepository::class);

        $this->assertSame(['Asha 50% off'], $this->names($customers->paginateForTable(new TableQuery(search: '50%'))));
        $this->assertSame(['Ravi_Patil'], $this->names($customers->paginateForTable(new TableQuery(search: 'i_P'))));
        $this->assertSame(['Asha 50% off'], $this->names($customers->paginateForTable(new TableQuery(search: '%'))));

        Coupon::factory()->create(['description' => 'Flat 10% off']);
        Coupon::factory()->create(['description' => 'Flat 100 off']);
        $coupons = app(CouponAdminRepository::class)->paginateForTable(new TableQuery(search: '10%'));
        $this->assertSame(['Flat 10% off'], collect($coupons->items())->pluck('description')->all());
    }

    private function linkFails(string $link): bool
    {
        return Validator::make(['link' => $link], ['link' => [new SafeLink]])->fails();
    }

    /**
     * @param  LengthAwarePaginator<int, User>  $page
     * @return array<int, string>
     */
    private function names($page): array
    {
        return collect($page->items())->pluck('name')->all();
    }
}
