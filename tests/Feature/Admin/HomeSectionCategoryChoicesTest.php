<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Admin\Enums\AdminRole;
use Florex\Catalog\Models\Category;
use Florex\Content\Enums\HomeSectionType;
use Florex\Content\Models\HomeSection;

/**
 * Category tiles choose their categories with checkboxes. What the section
 * shows on the home page now comes ticked, in that order.
 */
class HomeSectionCategoryChoicesTest extends AdminTestCase
{
    public function test_the_saved_categories_come_ticked_first_in_their_order_and_an_off_one_is_tagged(): void
    {
        $roses = Category::factory()->create(['name' => 'Roses']);
        $lilies = Category::factory()->create(['name' => 'Lilies']);
        $orchids = Category::factory()->inactive()->create(['name' => 'Orchids']);
        $section = $this->grid([$roses->id, $orchids->id]);

        $html = $this->editForm($section);

        $this->assertMatchesRegularExpression($this->ticked($roses), $html);
        $this->assertMatchesRegularExpression($this->ticked($orchids), $html);
        $this->assertDoesNotMatchRegularExpression($this->ticked($lilies), $html);
        $at = fn (Category $category): int => (int) strpos($html, 'id="category-category_ids-'.$category->id.'"');
        $this->assertLessThan($at($orchids), $at($roses), 'Saved order.');
        $this->assertLessThan($at($lilies), $at($orchids), 'Ticked ones first.');
        $this->assertStringContainsString('badge-light-secondary ms-1">Off</span>', $html);
        $this->assertStringContainsString('type="checkbox" id="category-category_ids-'.$roses->id.'"', $html);
    }

    public function test_a_grid_that_chose_none_shows_every_menu_category_ticked(): void
    {
        $a = Category::factory()->create(['name' => 'A', 'sort_order' => 2]);
        $b = Category::factory()->create(['name' => 'B', 'sort_order' => 1]);
        $off = Category::factory()->inactive()->create(['name' => 'C']);

        $html = $this->editForm($this->grid([]));

        $this->assertMatchesRegularExpression($this->ticked($a), $html);
        $this->assertMatchesRegularExpression($this->ticked($b), $html);
        $this->assertDoesNotMatchRegularExpression($this->ticked($off), $html);
    }

    public function test_several_ticked_categories_are_saved_in_the_order_posted(): void
    {
        $roses = Category::factory()->create(['name' => 'Roses']);
        $lilies = Category::factory()->create(['name' => 'Lilies']);
        $section = $this->grid([]);

        $this->asEditor()->patch(route('admin.content.home.update', $section), [
            'title' => 'Tiles', 'is_active' => '1', 'config' => ['columns' => '6', 'category_ids' => [$lilies->id, $roses->id]],
        ])->assertSessionHasNoErrors();

        $this->assertSame([$lilies->id, $roses->id], $section->refresh()->config['category_ids']);
    }

    public function test_an_unknown_category_is_refused_and_the_ticks_survive(): void
    {
        $roses = Category::factory()->create(['name' => 'Roses']);
        $lilies = Category::factory()->create(['name' => 'Lilies']);
        $section = $this->grid([$roses->id]);
        $post = ['title' => 'Tiles', 'is_active' => '1', 'config' => ['columns' => '6', 'category_ids' => [$lilies->id, 999999]]];

        $this->asEditor()->patch(route('admin.content.home.update', $section), $post)
            ->assertSessionHasErrors(['config.category_ids.1' => 'One of those categories no longer exists. Reload the page and choose again.']);
        $this->assertSame([$roses->id], $section->refresh()->config['category_ids']);

        $html = (string) $this->asEditor()->from(route('admin.content.home.edit', $section))
            ->followingRedirects()->patch(route('admin.content.home.update', $section), $post)->getContent();

        $this->assertMatchesRegularExpression($this->ticked($lilies), $html, 'The admin\'s own ticks are kept.');
        $this->assertDoesNotMatchRegularExpression($this->ticked($roses), $html);
        $this->assertStringContainsString('One of those categories no longer exists.', $html);
    }

    /**
     * @param  array<int, int>  $ids
     */
    private function grid(array $ids): HomeSection
    {
        return HomeSection::query()->create([
            'type' => HomeSectionType::CategoryGrid, 'title' => 'Tiles', 'is_active' => true, 'sort_order' => 0,
            'config' => ['columns' => 6, 'category_ids' => $ids],
        ]);
    }

    private function editForm(HomeSection $section): string
    {
        return (string) $this->asEditor()->get(route('admin.content.home.edit', $section))->assertOk()->getContent();
    }

    private function asEditor(): static
    {
        return $this->actingAs($this->admin(AdminRole::ContentEditor), 'admin');
    }

    private function ticked(Category $category): string
    {
        return '/id="category-category_ids-'.$category->id.'"[^>]*value="'.$category->id.'"\s+checked/';
    }
}
