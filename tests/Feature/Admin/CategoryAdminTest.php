<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Support\Images\ImageStore;
use Florex\Admin\Enums\AdminRole;
use Florex\Catalog\Http\Livewire\Admin\CategoriesTable;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Repositories\CategoryRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/**
 * Categories - the shop navigation, one flat level.
 */
class CategoryAdminTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(ImageStore::DISK);
    }

    public function test_the_form_asks_only_for_name_sort_order_image_and_live(): void
    {
        $this->actingAs($this->admin(AdminRole::Manager), 'admin');

        $page = $this->get(route('admin.catalog.categories.create'))->assertOk();

        foreach (['name', 'sort_order', 'image_file', 'is_active'] as $field) {
            $page->assertSee('name="'.$field.'"', false);
        }
        foreach (['description', 'meta_title', 'meta_description', 'show_in_menu'] as $field) {
            $page->assertDontSee('name="'.$field.'"', false);
        }

        $this->post(route('admin.catalog.categories.store'), ['name' => '', 'sort_order' => ''])
            ->assertSessionHasErrors(['name', 'sort_order', 'image_file']);
    }

    public function test_an_edit_can_switch_a_category_off_and_keeps_what_the_form_leaves_out(): void
    {
        $category = Category::factory()->create(['name' => 'Roses', 'description' => 'Kept']);

        $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->patch(route('admin.catalog.categories.update', $category), ['name' => 'Roses', 'sort_order' => '4', 'is_active' => '0'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.catalog.categories.index'));

        $category->refresh();
        $this->assertSame('Kept', $category->description);
        $this->assertFalse((bool) $category->is_active);
    }

    public function test_a_manager_can_add_a_category(): void
    {
        $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->post(route('admin.catalog.categories.store'), [
                'name' => 'Fresh Roses',
                'sort_order' => '3',
                'image_file' => UploadedFile::fake()->image('roses.jpg'),
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.catalog.categories.index'));

        $category = Category::query()->firstOrFail();

        $this->assertSame('Fresh Roses', $category->name);
        $this->assertSame('fresh-roses', $category->slug);
    }

    public function test_saving_a_category_clears_the_shop_menu_cache(): void
    {
        $categories = app(CategoryRepository::class);

        // Warm it, as every storefront page render does.
        $categories->menu();

        $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->post(route('admin.catalog.categories.store'), [
                'name' => 'Lilies',
                'sort_order' => '0',
                'image_file' => UploadedFile::fake()->image('lilies.jpg'),
                'is_active' => '1',
            ]);

        // A stale menu would answer with the empty tree it warmed, and the
        // admin's edit would appear to have done nothing at all.
        $this->assertTrue($categories->menu()->contains(
            fn (Category $category): bool => $category->name === 'Lilies'
        ));
    }

    public function test_renaming_a_category_keeps_its_slug(): void
    {
        $category = Category::factory()->create(['name' => 'Roses', 'slug' => 'roses']);

        $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->patch(route('admin.catalog.categories.update', $category), ['name' => 'Fresh Roses'])
            ->assertSessionHasNoErrors();

        $category->refresh();
        $this->assertSame('Fresh Roses', $category->name);
        $this->assertSame('roses', $category->slug);
    }

    public function test_a_parent_sent_by_hand_is_ignored(): void
    {
        $category = Category::factory()->create(['name' => 'Roses']);
        $other = Category::factory()->create();

        $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->patch(route('admin.catalog.categories.update', $category), [
                'name' => 'Roses', 'parent_id' => (string) $other->id,
            ])
            ->assertSessionHasNoErrors();

        $this->assertArrayNotHasKey('parent_id', $category->refresh()->getAttributes());
    }

    public function test_a_second_category_with_the_same_name_is_a_field_message(): void
    {
        Category::factory()->create(['name' => 'Roses', 'slug' => 'roses']);

        $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->post(route('admin.catalog.categories.store'), ['name' => 'Roses'])
            ->assertSessionHasErrors(['name' => 'Another category already has that name.']);

        $this->assertSame(1, Category::query()->count());
    }

    public function test_the_list_shows_every_category_in_shop_order(): void
    {
        Category::factory()->create(['name' => 'Anthuriums', 'sort_order' => 2]);
        Category::factory()->create(['name' => 'Zinnias', 'sort_order' => 1]);

        Livewire::actingAs($this->admin(AdminRole::Manager))
            ->test(CategoriesTable::class)
            ->assertViewHas('rows', fn ($rows): bool => $rows->pluck('name')->all() === ['Zinnias', 'Anthuriums']);
    }

    public function test_renaming_a_category_cannot_hide_it_from_the_menu(): void
    {
        $category = Category::factory()->create(['name' => 'Roses', 'show_in_menu' => true]);

        $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->patch(route('admin.catalog.categories.update', $category), [
                'name' => 'Rose Bouquets',
                'slug' => $category->slug,
                'show_in_menu' => '1',
                'is_active' => '1',
            ])
            ->assertRedirect();

        $this->assertSame('Rose Bouquets', $category->refresh()->name);
        $this->assertSame(true, $category->show_in_menu);
    }

    public function test_the_products_count_on_the_list_is_the_category_s_own(): void
    {
        $category = Category::factory()->create(['name' => 'Roses']);
        Product::factory()->count(3)->create(['category_id' => $category->id]);
        Category::factory()->create(['name' => 'Lilies']);

        Livewire::actingAs($this->admin(AdminRole::Manager))
            ->test(CategoriesTable::class)
            ->assertViewHas('rows', function ($rows) use ($category): bool {
                $counts = $rows->pluck('products_count', 'id')->all();

                return $counts[$category->id] === 3;
            });
    }

    public function test_operations_cannot_reach_the_categories_screen(): void
    {
        $this->actingAs($this->admin(AdminRole::Operations), 'admin')
            ->get(route('admin.catalog.categories.index'))
            ->assertForbidden();
    }
}
