<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront\Livewire;

use Florex\Catalog\Http\Livewire\Storefront\ShopFilters;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Models\Colour;
use Livewire\Livewire;
use Tests\Feature\Storefront\StorefrontTestCase;

/**
 * Ticking a filter navigates to the filtered URL, so the result is always a
 * shareable page and the listing stays one server-side query.
 */
class ShopFiltersTest extends StorefrontTestCase
{
    public function test_ticking_filters_navigates_to_the_filtered_url(): void
    {
        $category = Category::factory()->create();
        $category->setAttribute('products_count', 3);
        $colour = Colour::factory()->create();

        Livewire::withQueryParams(['q' => 'rose'])
            ->test(ShopFilters::class, ['categories' => collect([$category]), 'colours' => collect([$colour])])
            ->assertSee('('.'3'.')')
            ->set('categoryId', $category->id)
            ->assertRedirectContains('category_id='.$category->id)
            ->assertRedirectContains('q=rose');
    }

    public function test_clear_returns_to_the_unfiltered_page(): void
    {
        Livewire::withQueryParams(['available_only' => '1'])
            ->test(ShopFilters::class, ['categories' => collect(), 'colours' => collect()])
            ->assertSet('availableOnly', true)
            ->call('clear')
            ->assertRedirect();
    }

    public function test_the_shop_renders_the_component_with_a_no_js_form(): void
    {
        $this->get(route('shop'))
            ->assertOk()
            ->assertSee('wire:name="storefront.shop-filters"', false)
            ->assertSee('APPLY FILTERS');
    }
}
