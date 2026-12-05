<?php

declare(strict_types=1);

namespace Florex\Cart\Http\Livewire\Storefront;

use Florex\Cart\Actions\AddToWishlistAction;
use Florex\Cart\Actions\RemoveFromWishlistAction;
use Florex\Cart\Repositories\WishlistRepository;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Save / unsave a product without leaving the page.
 *
 * The rendered markup is still the plain POST form to the wishlist routes, so
 * with JavaScript off it behaves exactly as before. The product id is
 * #[Locked]: the browser cannot point the toggle at another product, and the
 * user id always comes from the session, never from the client.
 */
class WishlistToggle extends Component
{
    #[Locked]
    public int $productId;

    public bool $saved = false;

    public function mount(int $productId, WishlistRepository $wishlists): void
    {
        $this->productId = $productId;
        $userId = auth()->id();
        $this->saved = $userId !== null && $wishlists->contains((int) $userId, $productId);
    }

    public function toggle(AddToWishlistAction $add, RemoveFromWishlistAction $remove): void
    {
        $userId = auth()->id();

        if ($userId === null) {
            $this->redirectRoute('login');

            return;
        }

        if ($this->saved) {
            $remove->handle((int) $userId, $this->productId);
        } else {
            $add->handle((int) $userId, $this->productId);
        }

        $this->saved = ! $this->saved;
    }

    public function render(): View
    {
        return view('storefront.livewire.wishlist-toggle');
    }
}
