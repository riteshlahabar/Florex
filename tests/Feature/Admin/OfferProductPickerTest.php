<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Admin\Enums\AdminRole;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Florex\Offers\Enums\OfferSelectionType;
use Florex\Offers\Http\Livewire\Admin\OfferProductPicker;
use Florex\Offers\Models\Offer;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

/**
 * The offer form's category and product picker: searchable dropdowns whose
 * hidden inputs post with the form, so `OfferRequest` still decides what is
 * valid and `SaveOfferAction` still writes the one config the shop reads.
 */
class OfferProductPickerTest extends AdminTestCase
{
    public function test_the_products_list_follows_the_chosen_categories(): void
    {
        $roses = Category::factory()->create(['name' => 'Roses']);
        $lilies = Category::factory()->create(['name' => 'Lilies']);
        $this->productIn($roses, 'Red Roses', 'FLO-ROSE-001');
        $this->productIn($lilies, 'White Lilies', 'FLO-LILY-001');

        Livewire::actingAs($this->admin(), 'admin')
            ->test(OfferProductPicker::class)
            ->assertViewHas('productOptions', fn ($rows): bool => $rows->count() === 2)
            ->call('toggleCategory', $roses->id)
            ->assertViewHas('productOptions', fn ($rows): bool => $rows->pluck('name')->all() === ['Red Roses'])
            ->assertSeeHtml('name="category_ids[]" value="'.$roses->id.'"');
    }

    public function test_search_matches_name_or_sku_and_a_percent_is_literal(): void
    {
        $category = Category::factory()->create();
        $this->productIn($category, 'Red Roses', 'FLO-ROSE-001');
        $this->productIn($category, 'Lily 50% bunch', 'FLO-LILY-050');

        $picker = Livewire::actingAs($this->admin(), 'admin')->test(OfferProductPicker::class);

        $picker->set('productSearch', 'rose-001')
            ->assertViewHas('productOptions', fn ($rows): bool => $rows->pluck('name')->all() === ['Red Roses']);
        $picker->set('productSearch', 'lily')
            ->assertViewHas('productOptions', fn ($rows): bool => $rows->pluck('name')->all() === ['Lily 50% bunch']);
        $picker->set('productSearch', '%')
            ->assertViewHas('productOptions', fn ($rows): bool => $rows->pluck('name')->all() === ['Lily 50% bunch']);
        $picker->set('categorySearch', '%')
            ->assertViewHas('categoryOptions', fn ($rows): bool => $rows->isEmpty());
    }

    public function test_more_than_fifty_matches_asks_to_refine(): void
    {
        $category = Category::factory()->create();
        Product::factory()->count(OfferProductPicker::LIMIT + 1)->create(['category_id' => $category->id]);

        Livewire::actingAs($this->admin(), 'admin')
            ->test(OfferProductPicker::class)
            ->assertViewHas('productOptions', fn ($rows): bool => $rows->count() === OfferProductPicker::LIMIT)
            ->assertSee('Showing the first 50, refine your search.');
    }

    public function test_chosen_products_post_in_order_and_save(): void
    {
        $category = Category::factory()->create();
        $first = $this->productIn($category, 'Red Roses', 'FLO-ROSE-001');
        $second = $this->productIn($category, 'White Lilies', 'FLO-LILY-001');

        Livewire::actingAs($this->admin(), 'admin')
            ->test(OfferProductPicker::class)
            ->call('toggleProduct', $second->id)
            ->call('toggleProduct', $first->id)
            ->assertSet('productIds', [$second->id, $first->id])
            ->assertSeeHtml('name="product_ids[]" value="'.$second->id.'"')
            ->call('toggleProduct', $second->id)
            ->assertSet('productIds', [$first->id]);

        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.offers.collections.store'), [
                'title' => 'Picked', 'selection_type' => 'manual', 'is_active' => '1',
                'product_ids' => [(string) $second->id, (string) $first->id],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame([$second->id, $first->id], Offer::query()->firstOrFail()->selection_config['product_ids']);
    }

    public function test_an_unknown_id_is_never_added_and_locked_ids_cannot_be_set(): void
    {
        $picker = Livewire::actingAs($this->admin(), 'admin')->test(OfferProductPicker::class)
            ->call('toggleProduct', 999999)
            ->call('toggleCategory', 999999)
            ->assertSet('productIds', [])
            ->assertSet('categoryIds', []);

        $this->expectException(CannotUpdateLockedPropertyException::class);
        $picker->set('productIds', [999999]);
    }

    public function test_invalid_ids_are_refused_with_field_messages(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.offers.collections.store'), ['title' => 'Empty', 'selection_type' => 'manual'])
            ->assertSessionHasErrors(['product_ids' => 'Choose at least one product.']);

        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.offers.collections.store'), [
                'title' => 'Ghosts', 'selection_type' => 'category', 'category_ids' => ['999999'],
            ])
            ->assertSessionHasErrors(['category_ids.0' => 'One of those categories no longer exists.']);

        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.offers.collections.store'), ['title' => 'No cats', 'selection_type' => 'category'])
            ->assertSessionHasErrors(['category_ids' => 'Choose at least one category.']);

        $this->assertSame(0, Offer::query()->count());
    }

    public function test_a_failed_save_keeps_the_picked_products_and_shows_the_message(): void
    {
        $category = Category::factory()->create();
        $kept = $this->productIn($category, 'Red Roses', 'FLO-ROSE-001');

        $this->actingAs($this->admin(), 'admin')
            ->from(route('admin.offers.collections.create'))
            ->post(route('admin.offers.collections.store'), [
                'title' => '', 'selection_type' => 'manual',
                'category_ids' => [(string) $category->id], 'product_ids' => [(string) $kept->id, '999999'],
            ])
            ->assertRedirect(route('admin.offers.collections.create'));

        // The redirect flashed the old input and errors; the form reads them back.
        $html = $this
            ->get(route('admin.offers.collections.create'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('name="product_ids[]" value="'.$kept->id.'"', $html);
        $this->assertStringContainsString('name="category_ids[]" value="'.$category->id.'"', $html);
        $this->assertStringNotContainsString('value="999999"', $html);
        $this->assertStringContainsString('One of those products no longer exists.', $html);
        $this->assertMatchesRegularExpression('/data-invalid="true">\s*<label class="form-label" for="product_search"/', $html);
    }

    public function test_editing_shows_the_saved_products_including_an_offer_saved_from_skus(): void
    {
        $category = Category::factory()->create();
        $rose = $this->productIn($category, 'Red Roses', 'FLO-ROSE-001');
        $lily = $this->productIn($category, 'White Lilies', 'FLO-LILY-001');

        // How the old "Product SKUs" box saved an offer: SKUs resolved to ids.
        $offer = Offer::query()->create([
            'title' => 'Legacy', 'slug' => 'legacy', 'selection_type' => OfferSelectionType::Manual,
            'selection_config' => ['product_ids' => [$lily->id, $rose->id]], 'is_active' => true,
        ]);

        $html = $this->actingAs($this->admin(), 'admin')
            ->get(route('admin.offers.collections.edit', $offer))
            ->assertOk()
            ->getContent();

        $lilyAt = strpos($html, 'name="product_ids[]" value="'.$lily->id.'"');
        $roseAt = strpos($html, 'name="product_ids[]" value="'.$rose->id.'"');
        $this->assertNotFalse($lilyAt);
        $this->assertNotFalse($roseAt);
        $this->assertLessThan($roseAt, $lilyAt, 'The saved order is kept.');
        $this->assertStringContainsString('Remove White Lilies', $html);

        $categoryOffer = Offer::query()->create([
            'title' => 'By category', 'slug' => 'by-category', 'selection_type' => OfferSelectionType::Category,
            'selection_config' => ['category_ids' => [$category->id]], 'is_active' => true,
        ]);

        $this->actingAs($this->admin(), 'admin')
            ->get(route('admin.offers.collections.edit', $categoryOffer))
            ->assertOk()
            ->assertSee('name="category_ids[]" value="'.$category->id.'"', false);
    }

    public function test_an_admin_without_the_offers_ability_is_refused(): void
    {
        $this->actingAs($this->admin(AdminRole::Operations), 'admin')
            ->get(route('admin.offers.collections.create'))
            ->assertForbidden();

        Livewire::actingAs($this->admin(AdminRole::ContentEditor), 'admin')
            ->test(OfferProductPicker::class)
            ->assertForbidden();
    }

    public function test_the_offer_page_shows_exactly_the_chosen_products(): void
    {
        $category = Category::factory()->create();
        $chosen = $this->productIn($category, 'Chosen Roses', 'FLO-ROSE-001');
        $this->productIn($category, 'Other Lilies', 'FLO-LILY-001');

        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.offers.collections.store'), [
                'title' => 'Rose Week', 'selection_type' => 'manual', 'is_active' => '1',
                'product_ids' => [(string) $chosen->id],
            ])
            ->assertSessionHasNoErrors();

        $this->get('/offers/rose-week')
            ->assertOk()
            ->assertSee('Chosen Roses')
            ->assertDontSee('Other Lilies');
    }

    private function productIn(Category $category, string $name, string $sku): Product
    {
        $product = Product::factory()->create(['category_id' => $category->id, 'name' => $name, 'sku' => $sku]);
        ProductVariant::factory()->create(['product_id' => $product->id]);

        return $product;
    }
}
