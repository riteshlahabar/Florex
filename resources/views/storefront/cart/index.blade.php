<x-layouts.storefront title="Shopping Cart">
    <x-storefront.breadcrumbs :trail="[['label' => 'Cart']]" />

    <section class="inner-hero">
        <div class="container">
            <h1>Shopping Cart</h1>
        </div>
    </section>

    <section class="section">
        <div class="container">
            @if ($cart->items->isEmpty())
                <div class="empty-state">
                    <h3>Your cart is empty</h3>
                    <a href="{{ route('shop') }}" class="primary-btn">SHOP FLOWERS</a>
                </div>
            @else
                <div class="cart-layout">
                    <div class="cart-items">
                        @foreach ($cart->items as $item)
                            <article class="cart-item">
                                <div class="cart-item-info">
                                    <b>
                                        <a href="{{ route('product', $item->variant->product->slug) }}">
                                            {{ $item->variant->product->name }}
                                        </a>
                                    </b>
                                    <small>{{ $item->variant->name }}</small>
                                </div>

                                {{--
                                 | The line price is the snapshot taken when the
                                 | item was added, not today's price, so a price
                                 | change mid-session cannot silently reprice a
                                 | cart. RepriceCartAction handles that at
                                 | checkout, where the customer is told.
                                 --}}
                                <x-product.price :paise="$item->unit_price_paise" />

                                {{--
                                 | The quantity is editable here. It used to
                                 | render as text while `PATCH /cart/{item}`
                                 | existed with nothing pointing at it, so a
                                 | customer who wanted two of something had to
                                 | remove the line and add it again.
                                 --}}
                                <form method="post" action="{{ route('cart.update', $item) }}" class="cart-item-qty">
                                    @csrf
                                    @method('PATCH')

                                    <label for="quantity-{{ $item->id }}">Qty</label>
                                    <input
                                        type="number"
                                        id="quantity-{{ $item->id }}"
                                        name="quantity"
                                        value="{{ $item->quantity }}"
                                        min="1"
                                        max="99"
                                        inputmode="numeric"
                                        class="form-control"
                                    >
                                    <button type="submit" class="link-button">Update</button>
                                </form>

                                <form method="post" action="{{ route('cart.destroy', $item) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="link-button">Remove</button>
                                </form>
                            </article>
                        @endforeach
                    </div>

                    <aside class="cart-summary">
                        <h3>Order summary</h3>

                        <div class="summary-row">
                            <span>Subtotal</span><span>{{ $totals->subtotal->format() }}</span>
                        </div>

                        @if (! $totals->discount->isZero())
                            <div class="summary-row">
                                <span>Discount</span><span>-{{ $totals->discount->format() }}</span>
                            </div>
                        @endif

                        <div class="summary-row">
                            <span>Delivery</span><span>{{ $totals->deliveryCharge->format() }}</span>
                        </div>

                        @if (! $totals->tax->isZero())
                            <div class="summary-row">
                                <span>Tax</span><span>{{ $totals->tax->format() }}</span>
                            </div>
                        @endif

                        <div class="summary-row summary-total">
                            <span>Total</span><span>{{ $totals->total->format() }}</span>
                        </div>

                        <p class="checkout-notice">{{ setting('checkout.notice_text') }}</p>
                        <p class="checkout-notice">{{ setting('checkout.prepaid_notice') }}</p>

                        <a href="{{ route('checkout') }}" class="primary-btn">PROCEED TO CHECKOUT</a>
                    </aside>
                </div>
            @endif
        </div>
    </section>
</x-layouts.storefront>
