<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Admin\Enums\AdminRole;
use Florex\Catalog\Enums\VariantUnit;
use Florex\Catalog\Http\Livewire\Admin\ProductsTable;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The variant's Unit: what one price buys ("₹500 / bundle"). Chosen per
 * variant on the product form, and carried by the products sheet for the
 * variant the sheet's price column describes.
 */
class VariantUnitAdminTest extends AdminTestCase
{
    public function test_the_form_shows_a_required_unit_select_defaulting_to_piece(): void
    {
        $product = $this->product();
        ProductVariant::factory()->for($product)->create(['unit' => 'kg']);

        $html = (string) $this->actingAs($this->admin(), 'admin')
            ->get(route('admin.catalog.products.edit', $product))
            ->assertOk()->getContent();

        $this->assertMatchesRegularExpression('#for="variants-0-unit">\s*Unit\s*<span class="txt-danger">\*</span>#', $html);
        $this->assertMatchesRegularExpression('#<option value="kg"\s+selected#', $html);
        // The new-row template opens on piece.
        $this->assertMatchesRegularExpression('#<option value="piece"\s+selected#', $html);
    }

    public function test_the_form_saves_the_unit_of_each_variant(): void
    {
        $product = $this->product();

        $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->patch(route('admin.catalog.products.update', $product), $this->form($product, [
                $this->row('FLO-ROSE-010-B', 'bundle'),
                $this->row('FLO-ROSE-010-K', 'kg'),
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame(VariantUnit::Bundle, ProductVariant::query()->where('sku', 'FLO-ROSE-010-B')->firstOrFail()->unit);
        $this->assertSame(VariantUnit::Kg, ProductVariant::query()->where('sku', 'FLO-ROSE-010-K')->firstOrFail()->unit);
    }

    public function test_a_missing_or_unknown_unit_is_refused_on_its_own_row(): void
    {
        $product = $this->product();
        $missing = $this->row('FLO-ROSE-010-A', '');
        unset($missing['unit']);

        $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->patch(route('admin.catalog.products.update', $product), $this->form($product, [$missing, $this->row('FLO-ROSE-010-C', 'litre')]))
            ->assertSessionHasErrors([
                'variants.0.unit' => 'Please choose a unit - what one price buys, e.g. bundle or kg.',
                'variants.1.unit' => 'Please choose a unit from the list.',
            ]);

        $this->assertSame(0, ProductVariant::query()->count());
    }

    public function test_the_export_has_a_unit_column_for_the_quoted_variant(): void
    {
        $product = $this->product();
        ProductVariant::factory()->for($product)->create(['unit' => 'bundle']);

        $download = Livewire::actingAs($this->admin(AdminRole::Manager))
            ->test(ProductsTable::class)
            ->call('export', 'csv')
            ->assertFileDownloaded();
        $csv = (string) preg_replace('/^\xEF\xBB\xBF/', '', (string) base64_decode((string) data_get($download->effects, 'download.content'), true));
        [$headings, $row] = array_map('str_getcsv', array_values(array_filter(explode("\n", trim($csv)))));

        $this->assertSame('Unit', $headings[5]);
        $this->assertSame('bundle', $row[5]);
    }

    /**
     * @return array<string, array{string, VariantUnit}>
     */
    public static function typedUnits(): array
    {
        return [
            'key' => ['kg', VariantUnit::Kg],
            'label in capitals' => ['BUNDLE', VariantUnit::Bundle],
            'plural' => ['Dozens', VariantUnit::Dozen],
            'blank' => ['', VariantUnit::Piece],
        ];
    }

    #[DataProvider('typedUnits')]
    public function test_the_import_sets_the_unit_of_the_quoted_variant(string $typed, VariantUnit $expected): void
    {
        $product = $this->product();
        $quoted = ProductVariant::factory()->for($product)->create(['unit' => 'pack', 'is_default' => true]);
        $other = ProductVariant::factory()->for($product)->create(['unit' => 'pack', 'is_default' => false]);

        $this->importProducts([
            ['Product', 'SKU', 'Category', 'Unit'],
            [$product->name, $product->sku, $product->category->name, $typed],
        ])->assertSessionHas('status', 'Imported 1 row.');

        $this->assertSame($expected, $quoted->refresh()->unit);
        $this->assertSame(VariantUnit::Pack, $other->refresh()->unit);
    }

    public function test_a_sheet_without_the_unit_column_leaves_units_alone(): void
    {
        $product = $this->product();
        $variant = ProductVariant::factory()->for($product)->create(['unit' => 'kg']);

        $this->importProducts([
            ['Product', 'SKU', 'Category'],
            [$product->name, $product->sku, $product->category->name],
        ])->assertSessionHas('status', 'Imported 1 row.');

        $this->assertSame(VariantUnit::Kg, $variant->refresh()->unit);
    }

    public function test_an_unknown_unit_in_a_sheet_is_refused(): void
    {
        $product = $this->product();
        $variant = ProductVariant::factory()->for($product)->create(['unit' => 'kg']);

        $this->importProducts([
            ['Product', 'SKU', 'Category', 'Unit'],
            [$product->name, $product->sku, $product->category->name, 'litre'],
        ])->assertSessionMissing('status');

        $this->assertSame(VariantUnit::Kg, $variant->refresh()->unit);
    }

    /**
     * @return array<string, string>
     */
    private function row(string $sku, string $unit): array
    {
        return ['name' => $sku, 'sku' => $sku, 'unit' => $unit, 'price' => '500', 'mrp' => '600', 'is_active' => '1'];
    }

    /**
     * @param  array<int, array<string, string>>  $variants
     * @return array<string, mixed>
     */
    private function form(Product $product, array $variants): array
    {
        return [
            'category_id' => (string) $product->category_id,
            'name' => $product->name,
            'sku' => $product->sku,
            'short_description' => 'Roses.',
            'variants' => $variants,
        ];
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     */
    private function importProducts(array $rows): TestResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'imp').'.csv';
        $handle = fopen($path, 'wb');
        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }
        fclose($handle);

        return $this->actingAs($this->admin(), 'admin')
            ->from(route('admin.dashboard'))
            ->post(route('admin.catalog.products.import'), ['file' => new UploadedFile($path, 'import.csv', null, null, true)]);
    }
}
