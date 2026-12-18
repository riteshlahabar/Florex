<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Admin\Enums\AdminRole;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Models\Colour;
use Florex\Catalog\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Import on the list screens.
 *
 * The round trip is the contract: the headings an export writes are the
 * headings an import reads, so "export, edit in Excel, import" works without
 * anyone retyping a column.
 */
class TableImportTest extends AdminTestCase
{
    public function test_a_csv_adds_and_updates_colours_matched_on_slug(): void
    {
        Colour::factory()->create(['name' => 'Red', 'slug' => 'red', 'hex' => '#ff0000']);

        $this->import('admin.catalog.colours.import', 'csv', [
            ['Colour', 'Slug', 'Hex', 'Order', 'Status'],
            ['Red', 'red', '#aa0000', '3', 'Inactive'],
            ['Peach', '', '#ffcba4', '', 'Active'],
        ])->assertRedirect()->assertSessionHas('status', 'Imported 2 rows.');

        $this->assertSame(2, Colour::query()->count());
        $red = Colour::query()->where('slug', 'red')->firstOrFail();
        $this->assertSame('#aa0000', $red->hex);
        $this->assertFalse((bool) $red->is_active);
        $this->assertTrue(Colour::query()->where('slug', 'peach')->exists());
    }

    public function test_one_bad_row_imports_nothing_and_names_the_row(): void
    {
        $this->import('admin.catalog.colours.import', 'csv', [
            ['Colour', 'Slug', 'Hex'],
            ['Peach', '', '#ffcba4'],
            ['Mud', '', 'brown'],
        ])->assertSessionHasErrors('file');

        $this->assertSame(0, Colour::query()->count());
        $this->assertStringContainsString('Row 3', implode(' ', session('errors')->get('file')));
    }

    /**
     * Both binary formats go through PhpSpreadsheet readers.
     */
    #[DataProvider('spreadsheetFormats')]
    public function test_xlsx_and_xls_import_too(string $format): void
    {
        Category::factory()->create(['name' => 'Roses']);

        $this->import('admin.catalog.products.import', $format, [
            ['Product', 'SKU', 'Category', 'Price (INR)', 'MRP (INR)', 'Rating', 'Featured', 'Status'],
            ['Red Rose Bunch', 'FLO-ROSE-010', 'Roses', '795', '', '', 'Yes', 'Live'],
        ])->assertSessionHas('status', 'Imported 1 row.');

        $product = Product::query()->where('sku', 'FLO-ROSE-010')->firstOrFail();
        $this->assertSame('red-rose-bunch', $product->slug);
        $this->assertTrue((bool) $product->is_featured);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function spreadsheetFormats(): array
    {
        return ['xlsx' => ['xlsx'], 'xls' => ['xls']];
    }

    public function test_an_older_category_sheet_with_a_parent_column_imports_flat(): void
    {
        $this->import('admin.catalog.categories.import', 'csv', [
            ['Category', 'Slug', 'Parent', 'Products', 'Order', 'In the menu', 'Status'],
            ['Flowers', '', '', '', '1', 'Yes', 'Live'],
            ['Roses', '', 'Flowers', '', '2', 'No', 'Live'],
        ])->assertSessionHas('status');

        $roses = Category::query()->where('slug', 'roses')->firstOrFail();
        $this->assertArrayNotHasKey('parent_id', $roses->getAttributes());
        $this->assertFalse((bool) $roses->show_in_menu);
        $this->assertSame(2, Category::query()->count());
    }

    public function test_a_refused_row_rolls_the_whole_file_back(): void
    {
        $this->import('admin.catalog.categories.import', 'csv', [
            ['Category', 'Slug'],
            ['Lilies', ''],
            ['LILIES', 'other-lilies'],
        ])->assertSessionHasErrors('file');

        $this->assertSame(0, Category::query()->count());
    }

    public function test_a_non_spreadsheet_is_refused(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.catalog.colours.import'), [
                'file' => UploadedFile::fake()->createWithContent('evil.php', '<?php echo 1;'),
            ])
            ->assertSessionHasErrors('file');
    }

    public function test_import_carries_the_screens_ability(): void
    {
        $this->actingAs($this->admin(AdminRole::ContentEditor), 'admin')
            ->post(route('admin.catalog.colours.import'), [
                'file' => UploadedFile::fake()->createWithContent('c.csv', "Colour,Hex\nRed,#ff0000\n"),
            ])
            ->assertForbidden();

        $this->assertSame(0, Colour::query()->count());
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     */
    private function import(string $route, string $format, array $rows): TestResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'imp').'.'.$format;

        if ($format === 'csv') {
            $handle = fopen($path, 'wb');
            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);
        } else {
            $sheet = new Spreadsheet;
            $sheet->getActiveSheet()->fromArray($rows, null, 'A1', true);
            IOFactory::createWriter($sheet, ucfirst($format))->save($path);
        }

        $file = new UploadedFile($path, "import.{$format}", null, null, true);

        return $this->actingAs($this->admin(), 'admin')
            ->from(route('admin.dashboard'))
            ->post(route($route), ['file' => $file]);
    }
}
