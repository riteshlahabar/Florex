<?php

declare(strict_types=1);

namespace Florex\Cart\Http\Livewire\Storefront;

use Florex\Cart\Actions\CalculateCartTotalsAction;
use Florex\Cart\Actions\CountCartItemsAction;
use Florex\Cart\Actions\GetCartAction;
use Florex\Cart\Actions\RemoveCartItemAction;
use Florex\Cart\Actions\UpdateCartItemAction;
use Florex\Cart\Http\Controllers\Web\Concerns\ResolvesCurrentCart;
use Florex\Cart\Http\Support\GuestCartSession;
use Florex\Cart\Models\Cart;
use Florex\Catalog\Exceptions\OutOfStockException;
use Florex\Catalog\Exceptions\QuantityNotAllowedException;
use Florex\Catalog\Support\QuantityRule;
use Florex\Payments\Support\PaymentWording;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * The cart page's lines and summary: change a quantity or remove a line and
 * the totals recompute in place.
 *
 * Every write resolves the cart from the session again and goes through the
 * same Actions as the POST routes, which look the line up **within that
 * cart** - an item id from the browser can never reach someone else's line.
 * The markup keeps the PATCH / DELETE forms, so it works with JS off.
 */
class CartManager extends Component
{
    use ResolvesCurrentCart;

    /**
     * Quantity inputs, keyed by cart item id.
     *
     * @var array<int|string, int|string>
     */
    public array $quantities = [];

    public function mount(GetCartAction $getCart): void
    {
        foreach ($this->cart($getCart)->items as $item) {
            $this->quantities[$item->id] = $item->quantity;
        }
    }

    public function updateQuantity(int $itemId, GetCartAction $getCart, UpdateCartItemAction $update): void
    {
        // A typed 0 or negative number becomes 1, so the box never shows a
        // quantity the line total is not priced for.
        $typed = $this->quantities[$itemId] ?? null;
        if (is_numeric($typed) && (int) $typed < 1) {
            $this->quantities[$itemId] = 1;
        }

        $this->validate(
            ["quantities.{$itemId}" => ['required', 'integer', 'min:1', 'max:99']],
            [
                "quantities.{$itemId}.required" => 'Enter a quantity.',
                "quantities.{$itemId}.integer" => 'Enter a whole number.',
                "quantities.{$itemId}.min" => 'Choose at least one, or remove the item.',
                "quantities.{$itemId}.max" => 'For larger quantities please contact FLOREX directly.',
            ],
        );

        try {
            $update->handle($this->cart($getCart), $itemId, (int) $this->quantities[$itemId]);
        } catch (OutOfStockException|QuantityNotAllowedException $e) {
            $this->addError("quantities.{$itemId}", $e->getMessage());
            $this->quantities[$itemId] = (int) $this->cart($getCart)->items->firstWhere('id', $itemId)?->quantity;

            return;
        }

        $this->announceCount();
    }

    /**
     * The prototype's − / + buttons: one step of the variant down or up, saved
     * through the same validation as a typed quantity.
     */
    public function step(int $itemId, int $delta, GetCartAction $getCart, UpdateCartItemAction $update): void
    {
        // The minus button stops at the minimum: removing a line is REMOVE.
        $rule = QuantityRule::of($this->cart($getCart)->items->firstWhere('id', $itemId)?->variant);
        $wanted = (int) ($this->quantities[$itemId] ?? 1) + ($delta < 0 ? -$rule->step : $rule->step);
        $this->quantities[$itemId] = min($rule->max(), $rule->roundUp($wanted));
        $this->updateQuantity($itemId, $getCart, $update);
    }

    public function remove(int $itemId, GetCartAction $getCart, RemoveCartItemAction $remove): void
    {
        $remove->handle($this->cart($getCart), $itemId);
        unset($this->quantities[$itemId]);
        $this->announceCount();
    }

    public function render(GetCartAction $getCart, CalculateCartTotalsAction $totals, PaymentWording $paymentWording): View
    {
        $cart = $this->cart($getCart)->load('items.variant.product.images');

        return view('storefront.livewire.cart-manager', [
            'cart' => $cart,
            'totals' => $totals->handle($cart),
            'paymentNotice' => $paymentWording->notice(),
        ]);
    }

    private function cart(GetCartAction $getCart): Cart
    {
        return $this->currentCart(request(), $getCart);
    }

    /**
     * The header badge is plain markup outside this component; storefront.js
     * listens for this browser event and updates it.
     */
    private function announceCount(): void
    {
        $token = request()->hasSession() ? request()->session()->get(GuestCartSession::KEY) : null;
        $count = app(CountCartItemsAction::class)->handle(auth()->id(), is_string($token) ? $token : null);

        $this->dispatch('cart-updated', count: $count);
    }
}
