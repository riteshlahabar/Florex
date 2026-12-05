<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront\Livewire;

use Florex\Cart\Http\Livewire\Storefront\WishlistToggle;
use Florex\Cart\Models\Wishlist;
use Florex\Catalog\Models\Product;
use Florex\Customers\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class WishlistToggleTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_customer_toggles_a_product_in_and_out(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();

        $component = Livewire::actingAs($user)
            ->test(WishlistToggle::class, ['productId' => $product->id])
            ->assertSet('saved', false)
            ->call('toggle')
            ->assertSet('saved', true)
            ->assertSee('Saved to wishlist');

        $this->assertTrue(Wishlist::query()->where('user_id', $user->id)->where('product_id', $product->id)->exists());

        $component->call('toggle')->assertSet('saved', false);
        $this->assertSame(0, Wishlist::query()->count());
    }

    public function test_the_product_id_cannot_be_changed_from_the_browser(): void
    {
        $product = Product::factory()->create();

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::actingAs(User::factory()->create())
            ->test(WishlistToggle::class, ['productId' => $product->id])
            ->set('productId', $product->id + 1);
    }

    public function test_a_guest_is_offered_sign_in(): void
    {
        Livewire::test(WishlistToggle::class, ['productId' => Product::factory()->create()->id])
            ->assertSee('Sign in to save this');
    }
}
