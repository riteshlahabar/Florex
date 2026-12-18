<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Admin\Enums\AdminRole;
use Florex\Catalog\Http\Livewire\Admin\ProductsTable;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;

/**
 * Which category a product is in: the one dropdown, the list and the import.
 * Categories are one flat level.
 */
class ProductCategoryAdminTest extends AdminTestCase
{
    private Category $roses;

    private Category $lilies;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->roses = Category::factory()->create(['name' => 'Roses']);
        $this->lilies = Category::factory()->create(['name' => 'Lilies', 'is_active' => false]);
        $this->product = Product::factory()->create(['category_id' => $this->lilies->id, 'sku' => 'FLO-ROSE-010']);
        $this->actingAs($this->admin(AdminRole::Manager), 'admin');
    }

    public function test_the_form_has_one_category_dropdown_and_marks_a_switched_off_one(): void
    {
        $this->get(route('admin.catalog.products.edit', $this->product))
            ->assertOk()
            ->assertSee('name="category_id"', false)
            ->assertDontSee('subcategory_id', false)
            ->assertSee('Lilies (off)');
    }

    public function test_the_list_shows_and_filters_by_the_category(): void
    {
        $rose = Product::factory()->create(['category_id' => $this->roses->id]);

        Livewire::test(ProductsTable::class)
            ->assertSee('Lilies')
            ->set('filters.category', (string) $this->roses->id)
            ->assertViewHas('rows', fn ($rows): bool => $rows->pluck('id')->all() === [$rose->id]);
    }

    public function test_an_import_reads_a_name_in_any_case(): void
    {
        $this->import('FLO-NEW-001', 'roses')->assertSessionHasNoErrors();

        $this->assertSame($this->roses->id, Product::query()->where('sku', 'FLO-NEW-001')->value('category_id'));
    }

    public function test_an_older_sheet_with_a_sub_category_path_files_the_product_in_the_main_category(): void
    {
        $this->import('FLO-ROSE-010', 'Roses / Red')->assertSessionHasNoErrors();

        $this->assertSame($this->roses->id, $this->product->refresh()->category_id);
    }

    public function test_an_import_refuses_an_unknown_category(): void
    {
        $this->import('FLO-NEW-001', 'Nowhere')->assertSessionHasErrors('file');

        $this->assertSame(1, Product::query()->count());
    }

    private function import(string $sku, string $category): TestResponse
    {
        return $this->post(route('admin.catalog.products.import'), [
            'file' => UploadedFile::fake()->createWithContent('p.csv', "Product,SKU,Category\nRose bunch,{$sku},{$category}\n"),
        ]);
    }
}
