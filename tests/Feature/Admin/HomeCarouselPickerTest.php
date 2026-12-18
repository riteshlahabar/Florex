<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Admin\Enums\AdminRole;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Florex\Content\Actions\ResolveHomeSectionsAction;
use Florex\Content\Enums\HomeSectionType;
use Florex\Content\Http\Livewire\Admin\HomeCarouselPicker;
use Florex\Content\Models\HomeSection;
use Livewire\Livewire;

/**
 * The product carousel section chooses its products with the shared catalog
 * picker (the offers one): searchable categories, then the chosen
 * categories' products, chips in the order picked. The SKU box is gone; the
 * saved config keeps the keys the homepage resolver reads.
 */
class HomeCarouselPickerTest extends AdminTestCase
{
    public function test_the_carousel_form_has_the_picker_and_no_sku_box(): void
    {
        $html = (string) $this->asEditor()->get(route('admin.content.home.create', ['type' => 'product_carousel']))->assertOk()->getContent();

        $this->assertStringContainsString('wire:model.live="selectionType"', $html);
        $this->assertStringContainsString('name="config[selection]"', $html);
        $this->assertStringNotContainsString('product_skus', $html);
        $this->assertStringNotContainsString('Product SKUs', $html);
        $this->assertMatchesRegularExpression('/class="col-md-6"[^>]*>\s*<label class="form-label" for="config.limit"/', $html);
    }

    public function test_the_products_follow_the_chosen_categories_and_post_as_config_ids_in_order(): void
    {
        $roses = Category::factory()->create(['name' => 'Roses']);
        $lilies = Category::factory()->create(['name' => 'Lilies']);
        $red = $this->productIn($roses, 'Red Roses', 'FLO-ROSE-001');
        $pink = $this->productIn($roses, 'Pink Roses', 'FLO-ROSE-002');
        $this->productIn($lilies, 'White Lilies', 'FLO-LILY-001');

        Livewire::actingAs($this->admin(AdminRole::ContentEditor), 'admin')
            ->test(HomeCarouselPicker::class)
            ->set('selectionType', 'manual')
            ->assertViewHas('productOptions', fn ($rows): bool => $rows->count() === 3)
            ->call('toggleCategory', $roses->id)
            ->assertViewHas('productOptions', fn ($rows): bool => $rows->count() === 2)
            ->call('toggleProduct', $pink->id)
            ->call('toggleProduct', $red->id)
            ->assertSeeHtml('name="config[category_ids][]" value="'.$roses->id.'"')
            ->assertSeeHtmlInOrder(['name="config[product_ids][]" value="'.$pink->id.'"', 'name="config[product_ids][]" value="'.$red->id.'"']);
    }

    public function test_a_hand_picked_carousel_saves_and_the_homepage_shows_those_products_in_order(): void
    {
        $category = Category::factory()->create();
        $first = $this->productIn($category, 'First', 'FLO-A-001');
        $second = $this->productIn($category, 'Second', 'FLO-A-002');

        $this->asEditor()->post(route('admin.content.home.store'), [
            'type' => 'product_carousel', 'title' => 'Picks', 'is_active' => '1',
            'config' => ['selection' => 'manual', 'limit' => '8', 'product_ids' => [$second->id, $first->id]],
        ])->assertSessionHasNoErrors();

        $section = HomeSection::query()->sole();
        $this->assertSame([$second->id, $first->id], $section->config['product_ids']);
        $this->assertArrayNotHasKey('product_skus', $section->config);
        $this->assertSame(['Second', 'First'], app(ResolveHomeSectionsAction::class)->handle()->first()->items->pluck('name')->all());
    }

    public function test_choices_are_required_for_their_mode_and_unknown_ids_are_refused(): void
    {
        $this->asEditor()->post(route('admin.content.home.store'), [
            'type' => 'product_carousel', 'config' => ['selection' => 'manual', 'limit' => '8'],
        ])->assertSessionHasErrors(['config.product_ids' => 'Choose at least one product.']);

        $this->asEditor()->post(route('admin.content.home.store'), [
            'type' => 'product_carousel', 'config' => ['selection' => 'category', 'limit' => '8'],
        ])->assertSessionHasErrors(['config.category_ids' => 'Choose at least one category.']);

        $this->asEditor()->post(route('admin.content.home.store'), [
            'type' => 'product_carousel', 'config' => ['selection' => 'manual', 'product_ids' => ['999999']],
        ])->assertSessionHasErrors(['config.product_ids.0' => 'One of those products no longer exists.']);

        $this->assertSame(0, HomeSection::query()->count());
    }

    public function test_a_failed_save_keeps_the_picked_products(): void
    {
        $category = Category::factory()->create();
        $kept = $this->productIn($category, 'Kept Roses', 'FLO-K-001');

        $html = (string) $this->asEditor()->from(route('admin.content.home.create', ['type' => 'product_carousel']))
            ->followingRedirects()->post(route('admin.content.home.store'), [
                'type' => 'product_carousel', 'title' => str_repeat('x', 300),
                'config' => ['selection' => 'manual', 'product_ids' => [(string) $kept->id]],
            ])->getContent();

        $this->assertStringContainsString('name="config[product_ids][]" value="'.$kept->id.'"', $html);
        $this->assertStringContainsString('The title can be at most 255 characters.', $html);
    }

    public function test_editing_preselects_saved_products_including_an_old_sku_config(): void
    {
        $category = Category::factory()->create();
        $rose = $this->productIn($category, 'Red Roses', 'FLO-ROSE-001');
        $lily = $this->productIn($category, 'White Lilies', 'FLO-LILY-001');

        $byIds = $this->carousel(['selection' => 'manual', 'product_ids' => [$lily->id, $rose->id]]);
        $html = $this->editForm($byIds);
        $this->assertLessThan(
            strpos($html, 'name="config[product_ids][]" value="'.$rose->id.'"'),
            strpos($html, 'name="config[product_ids][]" value="'.$lily->id.'"'),
            'Saved order kept.',
        );

        $bySkus = $this->carousel(['selection' => 'manual', 'product_skus' => 'flo-lily-001, FLO-ROSE-001']);
        $html = $this->editForm($bySkus);
        $this->assertStringContainsString('name="config[product_ids][]" value="'.$lily->id.'"', $html);
        $this->assertStringContainsString('name="config[product_ids][]" value="'.$rose->id.'"', $html);
        $this->assertStringContainsString('Remove White Lilies', $html);
    }

    public function test_the_picker_is_closed_without_the_content_ability(): void
    {
        Livewire::actingAs($this->admin(AdminRole::Operations), 'admin')
            ->test(HomeCarouselPicker::class)
            ->assertForbidden();
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function carousel(array $config): HomeSection
    {
        return HomeSection::query()->create([
            'type' => HomeSectionType::ProductCarousel, 'title' => 'Picks', 'config' => $config + ['limit' => 8], 'sort_order' => 0, 'is_active' => true,
        ]);
    }

    private function editForm(HomeSection $section): string
    {
        return (string) $this->asEditor()->get(route('admin.content.home.edit', $section))->assertOk()->getContent();
    }

    private function productIn(Category $category, string $name, string $sku): Product
    {
        $product = Product::factory()->create(['category_id' => $category->id, 'name' => $name, 'sku' => $sku]);
        ProductVariant::factory()->create(['product_id' => $product->id]);

        return $product;
    }

    private function asEditor(): static
    {
        return $this->actingAs($this->admin(AdminRole::ContentEditor), 'admin');
    }
}
