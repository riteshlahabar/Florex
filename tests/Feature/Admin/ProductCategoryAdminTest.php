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
 * Which category a product is in: the two dropdowns, the list and the import.
 */
class ProductCategoryAdminTest extends AdminTestCase
{
    private Category $roses;

    private Category $red;

    private Category $lilies;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->roses = Category::factory()->create(['name' => 'Roses']);
        $this->red = Category::factory()->create(['name' => 'Red', 'parent_id' => $this->roses->id]);
        $this->lilies = Category::factory()->create(['name' => 'Lilies']);
        $this->product = Product::factory()->create(['category_id' => $this->lilies->id, 'sku' => 'FLO-ROSE-010']);
        $this->actingAs($this->admin(AdminRole::Manager), 'admin');
    }

    public function test_the_sub_category_is_what_is_stored(): void
    {
        $this->save($this->roses, $this->red)->assertSessionHasNoErrors();
        $this->assertSame($this->red->id, $this->product->refresh()->category_id);

        $this->save($this->lilies, null)->assertSessionHasNoErrors();
        $this->assertSame($this->lilies->id, $this->product->refresh()->category_id);
    }

    public function test_a_sub_category_is_required_when_the_category_has_them(): void
    {
        $this->save($this->roses, null)
            ->assertSessionHasErrors(['subcategory_id' => 'This category has sub-categories - please choose one.'])
            ->assertSessionDoesntHaveErrors('category_id');

        $this->assertSame($this->lilies->id, $this->product->refresh()->category_id);
    }

    public function test_the_sub_category_must_belong_to_the_category(): void
    {
        foreach ([$this->red, $this->lilies] as $wrong) {
            $this->save($this->lilies, $wrong)->assertSessionHasErrors('subcategory_id');
        }

        $this->assertSame($this->lilies->id, $this->product->refresh()->category_id);
    }

    public function test_a_post_with_only_category_id_still_works(): void
    {
        $this->patch(route('admin.catalog.products.update', $this->product), $this->fields(['category_id' => $this->red->id]))
            ->assertSessionHasNoErrors();

        $this->assertSame($this->red->id, $this->product->refresh()->category_id);
    }

    public function test_the_edit_form_preselects_both_and_marks_inactive_ones(): void
    {
        $this->red->update(['is_active' => false]);
        $this->product->update(['category_id' => $this->red->id]);

        $this->editPage()
            ->assertSee('<option value="'.$this->roses->id.'" selected>Roses</option>', false)
            ->assertSee('<option value="'.$this->red->id.'" selected>Red (off)</option>', false);
    }

    public function test_a_product_directly_in_a_parent_asks_for_a_sub_category(): void
    {
        $this->product->update(['category_id' => $this->roses->id]);

        $page = $this->editPage()
            ->assertSee('<option value="'.$this->roses->id.'" selected>Roses</option>', false)
            ->assertSee('<option value="'.$this->red->id.'" >Red</option>', false);

        $this->assertStringNotContainsString('id="subcategory-required" hidden', $page->getContent());
    }

    public function test_the_choices_survive_a_validation_error(): void
    {
        $edit = route('admin.catalog.products.edit', $this->product);

        $this->from($edit)->followingRedirects()
            ->patch(route('admin.catalog.products.update', $this->product), $this->fields([
                'category_id' => $this->roses->id, 'subcategory_id' => $this->red->id, 'name' => '',
            ]))
            ->assertSee('<option value="'.$this->roses->id.'" selected>Roses</option>', false)
            ->assertSee('<option value="'.$this->red->id.'" selected>Red</option>', false);
    }

    public function test_a_deeper_category_keeps_its_place(): void
    {
        $dark = Category::factory()->create(['name' => 'Dark', 'parent_id' => $this->red->id]);
        $this->product->update(['category_id' => $dark->id]);

        $this->editPage()->assertSee('<option value="'.$dark->id.'" selected>Red / Dark</option>', false);

        $this->save($this->roses, $dark)->assertSessionHasNoErrors();
        $this->assertSame($dark->id, $this->product->refresh()->category_id);

        // Red now has a sub-category of its own.
        $this->save($this->roses, $this->red)->assertSessionHasErrors('subcategory_id');
    }

    public function test_the_list_shows_both_and_a_category_filter_includes_its_sub_categories(): void
    {
        $this->product->update(['category_id' => $this->red->id]);
        $direct = Product::factory()->create(['category_id' => $this->roses->id]);
        Product::factory()->create(['category_id' => $this->lilies->id]);

        $ids = fn (array $expected): \Closure => fn ($rows): bool => $rows->pluck('id')->sort()->values()->all() === $expected;

        Livewire::test(ProductsTable::class)
            ->assertSee('Roses / Red')
            ->set('filters.category', (string) $this->roses->id)
            ->assertViewHas('rows', $ids([$this->product->id, $direct->id]))
            ->set('filters.placement', 'missing')
            ->assertViewHas('rows', $ids([$direct->id]));
    }

    public function test_an_import_tells_two_sub_categories_of_one_name_apart(): void
    {
        $redLily = Category::factory()->create(['name' => 'Red', 'parent_id' => $this->lilies->id]);

        $this->import('FLO-NEW-001', 'Red')->assertSessionHasErrors('file');
        $this->assertStringContainsString('"Lilies / Red"', implode(' ', session('errors')->get('file')));

        $this->import('FLO-NEW-001', 'Lilies / Red')->assertSessionHasNoErrors();
        $this->import('FLO-NEW-002', 'roses/red')->assertSessionHasNoErrors();

        $this->assertSame($redLily->id, Product::query()->where('sku', 'FLO-NEW-001')->value('category_id'));
        $this->assertSame($this->red->id, Product::query()->where('sku', 'FLO-NEW-002')->value('category_id'));
    }

    public function test_an_older_file_with_a_plain_name_does_not_move_a_product(): void
    {
        Category::factory()->create(['name' => 'Red', 'parent_id' => $this->lilies->id]);
        $this->product->update(['category_id' => $this->red->id]);

        foreach (['Roses', 'Red'] as $plain) {
            $this->import('FLO-ROSE-010', $plain)->assertSessionHasNoErrors();
            $this->assertSame($this->red->id, $this->product->refresh()->category_id);
        }
    }

    public function test_an_import_refuses_a_parent_for_a_new_product_and_an_unknown_name(): void
    {
        $this->import('FLO-NEW-001', 'Roses')->assertSessionHasErrors('file');
        $this->import('FLO-NEW-001', 'Nowhere')->assertSessionHasErrors('file');

        $this->assertSame(1, Product::query()->count());
    }

    private function save(Category $category, ?Category $subCategory): TestResponse
    {
        return $this->patch(route('admin.catalog.products.update', $this->product), $this->fields([
            'category_id' => (string) $category->id,
            'subcategory_id' => (string) $subCategory?->id,
        ]));
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function fields(array $changes): array
    {
        return [
            'name' => 'Rose bunch',
            'sku' => 'FLO-ROSE-010',
            'short_description' => 'Roses.',
            ...$changes,
        ];
    }

    private function editPage(): TestResponse
    {
        return $this->get(route('admin.catalog.products.edit', $this->product))->assertOk();
    }

    private function import(string $sku, string $category): TestResponse
    {
        return $this->post(route('admin.catalog.products.import'), [
            'file' => UploadedFile::fake()->createWithContent('p.csv', "Product,SKU,Category\nRose bunch,{$sku},{$category}\n"),
        ]);
    }
}
