<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Support\Images\ImageStore;
use Florex\Admin\Enums\AdminRole;
use Florex\Catalog\Http\Livewire\Admin\SubCategoriesTable;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Repositories\CategoryRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;

/**
 * Sub-categories: the same table as categories, one level down.
 */
class SubCategoryAdminTest extends AdminTestCase
{
    private Category $roses;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(ImageStore::DISK);
        $this->roses = Category::factory()->create(['name' => 'Roses', 'slug' => 'roses']);
        $this->actingAs($this->admin(AdminRole::Manager), 'admin');
    }

    public function test_the_sidebar_item_sits_directly_below_categories(): void
    {
        $catalogue = collect(config('admin-nav'))->firstWhere('label', 'Catalogue');
        $labels = array_column($catalogue['items'], 'label');

        $this->assertSame('Sub-categories', $labels[array_search('Categories', $labels, true) + 1]);

        $this->actingAs($this->admin(AdminRole::Operations), 'admin')
            ->get(route('admin.catalog.sub-categories.index'))
            ->assertForbidden();
    }

    public function test_the_form_asks_only_for_parent_name_sort_order_image_and_live(): void
    {
        $page = $this->get(route('admin.catalog.sub-categories.create'))->assertOk();

        foreach (['parent_id', 'name', 'sort_order', 'image_file', 'is_active'] as $field) {
            $page->assertSee('name="'.$field.'"', false);
        }
        foreach (['slug', 'description', 'meta_title', 'meta_description', 'show_in_menu'] as $field) {
            $page->assertDontSee('name="'.$field.'"', false);
        }

        $this->post(route('admin.catalog.sub-categories.store'), ['name' => '', 'sort_order' => ''])
            ->assertSessionHasErrors(['parent_id', 'name', 'sort_order', 'image_file']);
    }

    public function test_adding_one_returns_to_the_list_and_clears_the_shop_menu_cache(): void
    {
        $categories = app(CategoryRepository::class);
        $categories->menuTree();

        $this->post(route('admin.catalog.sub-categories.store'), [
            'parent_id' => (string) $this->roses->id,
            'name' => 'Red Roses',
            'sort_order' => '2',
            'image_file' => UploadedFile::fake()->image('red.jpg'),
            'is_active' => '1',
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.catalog.sub-categories.index'));

        $red = Category::query()->where('slug', 'red-roses')->firstOrFail();
        $this->assertSame($this->roses->id, $red->parent_id);
        $this->assertSame(['Red Roses'], $categories->menuTree()->firstOrFail()->children->pluck('name')->all());
    }

    public function test_an_edit_can_rename_move_and_switch_off(): void
    {
        $red = $this->subCategory('Red Roses');
        $slug = $red->slug;
        $lilies = Category::factory()->create(['name' => 'Lilies']);

        $this->get(route('admin.catalog.sub-categories.edit', $red))->assertOk()->assertSee('Red Roses');
        $this->patch(route('admin.catalog.sub-categories.update', $red), [
            'parent_id' => (string) $lilies->id, 'name' => 'Deep Red', 'sort_order' => '5', 'is_active' => '0',
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.catalog.sub-categories.index'));

        $red->refresh();
        $this->assertSame([$lilies->id, 'Deep Red', $slug, 5, false],
            [$red->parent_id, $red->name, $red->slug, $red->sort_order, $red->is_active]);
    }

    public function test_the_parent_must_be_a_main_category_and_never_itself(): void
    {
        $red = $this->subCategory('Red Roses');
        $white = $this->subCategory('White Roses');

        foreach ([$red->id, $white->id, 999999, ''] as $parent) {
            $this->patch(route('admin.catalog.sub-categories.update', $red), [
                'parent_id' => (string) $parent, 'name' => 'Red Roses', 'sort_order' => '0',
            ])->assertSessionHasErrors('parent_id');
        }

        $this->assertSame($this->roses->id, $red->refresh()->parent_id);
        $this->assertSame([$this->roses->id => 'Roses'], app(CategoryRepository::class)->parentOptions($red));
    }

    public function test_editing_a_deeper_one_keeps_its_parent(): void
    {
        $red = $this->subCategory('Red Roses');
        $dark = $this->subCategory('Dark Red', $red);

        $this->get(route('admin.catalog.sub-categories.edit', $dark))
            ->assertOk()
            ->assertSee('<option value="'.$red->id.'" selected', false);
        $this->patch(route('admin.catalog.sub-categories.update', $dark), [
            'parent_id' => (string) $red->id, 'name' => 'Darkest Red', 'sort_order' => '0',
        ])->assertSessionHasNoErrors();

        $this->assertSame($red->id, $dark->refresh()->parent_id);
        $this->assertSame('Darkest Red', $dark->name);
    }

    public function test_a_top_level_category_cannot_be_reached_by_its_id(): void
    {
        $this->get(route('admin.catalog.sub-categories.edit', $this->roses))->assertNotFound();
        $this->patch(route('admin.catalog.sub-categories.update', $this->roses), ['name' => 'Changed'])->assertNotFound();
        $this->post(route('admin.catalog.sub-categories.toggle', $this->roses))->assertNotFound();
        $this->delete(route('admin.catalog.sub-categories.destroy', $this->roses))->assertNotFound();

        $this->assertSame('Roses', $this->roses->refresh()->name);
        $this->assertTrue($this->roses->is_active);
    }

    public function test_the_toggle_and_the_guarded_delete(): void
    {
        $red = $this->subCategory('Red Roses');
        $list = route('admin.catalog.sub-categories.index', ['filters' => ['parent' => $this->roses->id]]);

        $this->from($list)->post(route('admin.catalog.sub-categories.toggle', $red))->assertRedirect($list);
        $this->assertFalse($red->refresh()->is_active);

        $product = Product::factory()->create(['category_id' => $red->id]);
        $this->from($list)->delete(route('admin.catalog.sub-categories.destroy', $red))
            ->assertRedirect($list)
            ->assertSessionHasErrors('category');
        $this->assertModelExists($red);

        $product->delete();
        $this->delete(route('admin.catalog.sub-categories.destroy', $red))
            ->assertRedirect(route('admin.catalog.sub-categories.index'));
        $this->assertModelMissing($red);
    }

    public function test_the_list_shows_only_sub_categories_and_filters_searches_and_sorts(): void
    {
        $lilies = Category::factory()->create(['name' => 'Lilies']);
        $red = $this->subCategory('Red Roses');
        $this->subCategory('White Roses');
        $this->subCategory('Asiatic', $lilies);
        Product::factory()->count(2)->create(['category_id' => $red->id]);

        $names = fn (array $expected): \Closure => fn ($rows): bool => $rows->pluck('name')->all() === $expected;

        Livewire::test(SubCategoriesTable::class)
            ->assertViewHas('rows', $names(['Asiatic', 'Red Roses', 'White Roses']))
            ->assertViewHas('rows', fn ($rows): bool => $rows->firstWhere('id', $red->id)->products_count === 2)
            ->call('sortBy', 'parent')->call('sortBy', 'parent')
            ->assertViewHas('rows', $names(['Red Roses', 'White Roses', 'Asiatic']))
            ->call('sortBy', 'products_count')->call('sortBy', 'products_count')
            ->assertViewHas('rows', $names(['Red Roses', 'White Roses', 'Asiatic']))
            ->set('filters.parent', (string) $lilies->id)
            ->assertViewHas('rows', $names(['Asiatic']))
            ->set('filters.parent', '')
            ->set('search', 'white')
            ->assertViewHas('rows', $names(['White Roses']));
    }

    public function test_the_first_sub_category_says_how_many_products_need_reassigning(): void
    {
        $products = Product::factory()->count(3)->create(['category_id' => $this->roses->id]);
        $list = route('admin.catalog.sub-categories.index');

        $this->get($list)->assertOk()->assertDontSee('to reassign');

        $this->subCategory('Red Roses');

        $this->get($list)
            ->assertSee('3 products to reassign')
            ->assertSee(route('admin.catalog.products.index', ['filters' => ['category' => $this->roses->id, 'placement' => 'missing']]));
        $this->assertSame($this->roses->id, $products[0]->refresh()->category_id);
    }

    public function test_an_exported_file_imports_back(): void
    {
        $red = $this->subCategory('Red Roses');

        Livewire::test(SubCategoriesTable::class)->call('export', 'csv')->assertFileDownloaded();

        $this->import(['Red Roses', $red->slug, 'Roses', '0', '7', 'Yes', 'Inactive'])
            ->assertSessionHas('status', 'Imported 1 row.');

        $red->refresh();
        $this->assertSame([$this->roses->id, 7, false], [$red->parent_id, $red->sort_order, $red->is_active]);
    }

    public function test_an_import_cannot_break_the_levels(): void
    {
        $red = $this->subCategory('Red Roses');
        Category::factory()->create(['name' => 'Lilies', 'slug' => 'lilies']);

        // No parent; a main category; a parent that is itself a sub-category.
        $this->import(['Pink Roses', '', '', '', '', '', ''])->assertSessionHasErrors('file');
        $this->import(['Lilies', 'lilies', 'Roses', '', '', '', ''])->assertSessionHasErrors('file');
        $this->import(['Dark Red', '', 'Red Roses', '', '', '', ''])->assertSessionHasErrors('file');

        // On the Categories import: Roses has sub-categories, and a blank
        // parent must not lift Red Roses out of Roses.
        $this->import(['Roses', 'roses', 'Lilies', '', '', '', ''], 'categories')->assertSessionHasErrors('file');
        $this->import(['Red Roses', $red->slug, '', '', '', '', ''], 'categories')->assertSessionHasErrors('file');

        $this->assertSame(3, Category::query()->count());
        $this->assertNull($this->roses->refresh()->parent_id);
        $this->assertSame($this->roses->id, $red->refresh()->parent_id);
    }

    private function subCategory(string $name, ?Category $parent = null): Category
    {
        return Category::factory()->create(['name' => $name, 'parent_id' => ($parent ?? $this->roses)->id]);
    }

    /**
     * @param  array<int, string>  $row
     */
    private function import(array $row, string $screen = 'sub-categories'): TestResponse
    {
        $csv = "Category,Slug,Parent,Products,Order,In the menu,Status\n".implode(',', $row)."\n";

        return $this->post(route("admin.catalog.{$screen}.import"), [
            'file' => UploadedFile::fake()->createWithContent('import.csv', $csv),
        ]);
    }
}
