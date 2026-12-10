<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Admin\Enums\AdminRole;
use Florex\Catalog\Http\Livewire\Admin\CategoriesTable;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Repositories\CategoryRepository;
use Livewire\Livewire;

/**
 * Categories - the shop navigation.
 *
 * The cycle tests are the ones worth having. A category parented under its own
 * descendant is not a cosmetic mistake: `CategoryRepository::descendantIds()`
 * is what /category/{slug} uses to include a parent's children, and against a
 * cycle it walks a set that never reaches the root. It is guarded in two places
 * on purpose - the picker does not offer the option, and the Form Request
 * refuses it anyway, because the picker is only a suggestion to whatever posts
 * the form.
 */
class CategoryAdminTest extends AdminTestCase
{
    public function test_a_manager_can_add_a_category(): void
    {
        $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->post(route('admin.catalog.categories.store'), [
                'name' => 'Fresh Roses',
                'show_in_menu' => '1',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.catalog.categories.index'));

        $category = Category::query()->firstOrFail();

        $this->assertSame('Fresh Roses', $category->name);
        $this->assertSame('fresh-roses', $category->slug);
        $this->assertNull($category->parent_id);
    }

    public function test_saving_a_category_clears_the_shop_menu_cache(): void
    {
        $categories = app(CategoryRepository::class);

        // Warm it, as every storefront page render does.
        $categories->menuTree();

        $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->post(route('admin.catalog.categories.store'), [
                'name' => 'Lilies',
                'show_in_menu' => '1',
                'is_active' => '1',
            ]);

        // A stale menu would answer with the empty tree it warmed, and the
        // admin's edit would appear to have done nothing at all.
        $this->assertTrue($categories->menuTree()->contains(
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

    public function test_a_category_cannot_be_parented_to_itself(): void
    {
        $category = Category::factory()->create(['name' => 'Roses']);

        $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->patch(route('admin.catalog.categories.update', $category), [
                'name' => 'Roses',
                'slug' => $category->slug,
                'parent_id' => (string) $category->id,
            ])
            ->assertSessionHasErrors('parent_id');

        $this->assertNull($category->refresh()->parent_id);
    }

    public function test_a_category_cannot_be_parented_to_its_own_descendant(): void
    {
        $parent = Category::factory()->create(['name' => 'Flowers']);
        $child = Category::factory()->create(['name' => 'Roses', 'parent_id' => $parent->id]);
        $grandchild = Category::factory()->create(['name' => 'Red Roses', 'parent_id' => $child->id]);

        $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->patch(route('admin.catalog.categories.update', $parent), [
                'name' => 'Flowers',
                'slug' => $parent->slug,
                // Two levels down, so a check that only compares against the
                // direct children would let this through.
                'parent_id' => (string) $grandchild->id,
            ])
            ->assertSessionHasErrors('parent_id');

        $this->assertNull($parent->refresh()->parent_id);
    }

    /**
     * The picker is the first guard, and it has to exclude switched-off
     * descendants too - `descendantIds()` filters on `is_active`, which is
     * right for a shop page and wrong here.
     */
    public function test_the_parent_picker_leaves_out_the_category_and_its_descendants(): void
    {
        $parent = Category::factory()->create(['name' => 'Flowers']);
        $child = Category::factory()->create(['name' => 'Roses', 'parent_id' => $parent->id]);
        $hiddenChild = Category::factory()->inactive()->create(['name' => 'Old Roses', 'parent_id' => $child->id]);
        $unrelated = Category::factory()->create(['name' => 'Plants']);

        $options = app(CategoryRepository::class)->selectableParents($parent);

        $this->assertArrayNotHasKey($parent->id, $options);
        $this->assertArrayNotHasKey($child->id, $options);
        $this->assertArrayNotHasKey($hiddenChild->id, $options);
        $this->assertArrayHasKey($unrelated->id, $options);
    }

    public function test_a_second_category_with_the_same_name_is_a_field_message(): void
    {
        Category::factory()->create(['name' => 'Roses', 'slug' => 'roses']);

        $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->post(route('admin.catalog.categories.store'), ['name' => 'Roses'])
            ->assertSessionHasErrors(['name' => 'Another category already has that name.']);

        $this->assertSame(1, Category::query()->count());
    }

    /**
     * The list reads as the taxonomy, not as a flat alphabetical set: a parent
     * is immediately followed by its own children.
     */
    public function test_the_list_is_in_tree_order_by_default(): void
    {
        $zed = Category::factory()->create(['name' => 'Zinnias', 'sort_order' => 1]);
        $alpha = Category::factory()->create(['name' => 'Anthuriums', 'sort_order' => 2]);
        $zedChild = Category::factory()->create(['name' => 'Dwarf Zinnias', 'parent_id' => $zed->id]);

        Livewire::actingAs($this->admin(AdminRole::Manager))
            ->test(CategoriesTable::class)
            ->assertViewHas('rows', fn ($rows): bool => $rows->pluck('name')->all() === [
                'Zinnias', 'Dwarf Zinnias', 'Anthuriums',
            ]);

        $this->assertSame($zed->id, $zedChild->refresh()->parent_id);
        $this->assertNull($alpha->parent_id);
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
