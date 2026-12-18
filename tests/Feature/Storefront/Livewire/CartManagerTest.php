<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront\Livewire;

use Florex\Cart\Http\Livewire\Storefront\CartManager;
use Florex\Cart\Models\Cart;
use Florex\Cart\Models\CartItem;
use Florex\Catalog\Models\ProductVariant;
use Florex\Customers\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CartManagerTest extends TestCase
{
    use RefreshDatabase;

    private function cartWithLine(User $user, int $quantity = 1): CartItem
    {
        $cart = Cart::query()->create(['user_id' => $user->id, 'expires_at' => now()->addDays(30)]);
        $variant = ProductVariant::factory()->create(['price_paise' => 79500]);

        return $cart->items()->create(['product_variant_id' => $variant->id, 'quantity' => $quantity, 'unit_price_paise' => 79500]);
    }

    public function test_changing_a_quantity_recomputes_the_summary_and_announces_the_count(): void
    {
        $user = User::factory()->create();
        $line = $this->cartWithLine($user);

        Livewire::actingAs($user)
            ->test(CartManager::class)
            ->assertSee('₹795')
            ->set("quantities.{$line->id}", 3)
            ->call('updateQuantity', $line->id)
            ->assertHasNoErrors()
            ->assertDispatched('cart-updated', count: 3)
            ->assertSee('₹2,385');

        $this->assertSame(3, $line->refresh()->quantity);
    }

    public function test_a_typed_zero_becomes_the_minimum_of_one(): void
    {
        $user = User::factory()->create();
        $line = $this->cartWithLine($user, 2);

        Livewire::actingAs($user)
            ->test(CartManager::class)
            ->set("quantities.{$line->id}", 0)
            ->call('updateQuantity', $line->id)
            ->assertHasNoErrors()
            ->assertSet("quantities.{$line->id}", 1);

        $this->assertSame(1, $line->refresh()->quantity);
    }

    public function test_a_quantity_above_the_maximum_is_refused_with_a_message(): void
    {
        $user = User::factory()->create();
        $line = $this->cartWithLine($user, 2);

        Livewire::actingAs($user)
            ->test(CartManager::class)
            ->set("quantities.{$line->id}", 100)
            ->call('updateQuantity', $line->id)
            ->assertHasErrors("quantities.{$line->id}");

        $this->assertSame(2, $line->refresh()->quantity);
    }

    public function test_the_plus_and_minus_buttons_step_the_quantity(): void
    {
        $user = User::factory()->create();
        $line = $this->cartWithLine($user, 2);

        Livewire::actingAs($user)
            ->test(CartManager::class)
            ->call('step', $line->id, 1)
            ->assertDispatched('cart-updated', count: 3)
            ->assertSee('₹2,385')
            ->call('step', $line->id, -1)
            ->call('step', $line->id, -1)
            ->assertHasNoErrors()
            ->call('step', $line->id, -1)
            ->assertHasNoErrors()
            ->assertSet("quantities.{$line->id}", 1);

        $this->assertSame(1, $line->refresh()->quantity);
    }

    public function test_removing_a_line_empties_the_cart(): void
    {
        $user = User::factory()->create();
        $line = $this->cartWithLine($user);

        Livewire::actingAs($user)
            ->test(CartManager::class)
            ->call('remove', $line->id)
            ->assertSee('Your cart is empty')
            ->assertDispatched('cart-updated', count: 0);
    }

    public function test_another_customers_line_cannot_be_touched(): void
    {
        $theirs = $this->cartWithLine(User::factory()->create(), 2);
        $me = User::factory()->create();
        $this->cartWithLine($me);

        Livewire::actingAs($me)->test(CartManager::class)->call('remove', $theirs->id)->assertNotFound();

        $this->assertTrue(CartItem::query()->whereKey($theirs->id)->exists());
    }
}
