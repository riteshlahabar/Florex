<div>
    @if ($cart->items->isEmpty())
        <section class="flow-card cart-empty">
            <span class="flow-eyebrow">YOUR CART</span>
            <h2 class="flow-title">Your cart is empty</h2>
            <p>Find something beautiful for your next special moment.</p>
            <a href="{{ route('shop') }}" class="flow-btn">SHOP FLOWERS &rarr;</a>
        </section>
    @else
        <div class="cart-layout">
            <section class="flow-card">
                <div class="flow-card-head">
                    <h2 class="flow-title">Your selected flowers</h2>
                    <span class="flow-eyebrow">{{ $cart->items->sum('quantity') }} {{ \Illuminate\Support\Str::plural('ITEM', $cart->items->sum('quantity')) }}</span>
                </div>

                @foreach ($cart->items as $item)
                    @php
                        $product = $item->variant->product;
                        $image = $product->images->first();
                    @endphp
                    <div class="cart-line" wire:key="cart-item-{{ $item->id }}">
                        @if ($image)
                            <img src="{{ asset($image->path) }}" alt="{{ $image->alt ?: $product->name }}">
                        @else
                            <span class="cart-line-placeholder">✿</span>
                        @endif
                        <div>
                            <h4><a href="{{ route('product', $product->slug) }}">{{ $product->name }}</a></h4>
                            @php($unit = \Florex\Catalog\Enums\VariantUnit::of($item->variant->unit))
                            @php($rule = \Florex\Catalog\Support\QuantityRule::of($item->variant))
                            <small>{{ $item->variant->name }} &middot; {{ $item->unit_price_paise->format() }} <span class="price-unit">/ {{ $unit->label() }}</span> &middot; <span class="cart-line-qty">{{ $unit->quantity($item->quantity) }}</span></small>

                            {{--
                             | − and + are submit buttons carrying the new
                             | quantity, so they work without JS; with Livewire
                             | they call step() instead. The number stays
                             | editable for larger changes.
                             --}}
                            <form method="post" action="{{ route('cart.update', $item) }}" class="qty-control" wire:submit="updateQuantity({{ $item->id }})">
                                @csrf
                                @method('PATCH')
                                <label class="sr-only" for="quantity-{{ $item->id }}">Quantity</label>
                                <input type="number" id="quantity-{{ $item->id }}" name="quantity" value="{{ $item->quantity }}"
                                    wire:model="quantities.{{ $item->id }}" wire:change="updateQuantity({{ $item->id }})"
                                    min="{{ $rule->min }}" max="{{ $rule->max() }}" step="{{ $rule->step }}" inputmode="numeric">
                                {{--
                                 | Tree order matters without JS: Enter submits
                                 | the first submit button (Update, which sends
                                 | the typed number), and a clicked − or + sits
                                 | after the input so its value is the one PHP
                                 | keeps. CSS puts − back in front.
                                 --}}
                                <button type="submit" class="sr-only">Update</button>
                                <button type="submit" name="quantity" value="{{ $rule->roundUp($item->quantity - $rule->step) }}" class="qty-minus"
                                    @disabled($item->quantity <= $rule->min) wire:click.prevent="step({{ $item->id }}, -1)" aria-label="{{ $rule->step }} fewer">&minus;</button>
                                <button type="submit" name="quantity" value="{{ min($rule->max(), $rule->roundUp($item->quantity + $rule->step)) }}"
                                    wire:click.prevent="step({{ $item->id }}, 1)" aria-label="{{ $rule->step }} more">+</button>
                            </form>
                            <x-product.quantity-note :variant="$item->variant" />
                            @unless ($rule->allows($item->quantity))
                                <small class="field-error" role="alert">Please change this quantity before checkout.</small>
                            @endunless
                            @unless ($item->isAvailable())
                                <small class="field-error" role="alert">No longer on sale. Please remove it before checkout.</small>
                            @endunless
                            <form method="post" action="{{ route('cart.destroy', $item) }}" class="inline-form" wire:submit="remove({{ $item->id }})">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="cart-remove">REMOVE</button>
                            </form>
                            @error('quantities.'.$item->id)<small class="field-error" role="alert">{{ $message }}</small>@enderror
                        </div>
                        {{--
                         | The line price is the snapshot taken when the item
                         | was added, not today's price, so a price change
                         | mid-session cannot silently reprice a cart.
                         | RepriceCartAction handles that at checkout, where
                         | the customer is told.
                         --}}
                        <b class="cart-price">{{ $item->unit_price_paise->times($item->quantity)->format() }}</b>
                    </div>
                @endforeach

                <a href="{{ route('shop') }}" class="flow-btn light">&larr; CONTINUE SHOPPING</a>
            </section>

            <aside class="flow-card">
                <span class="flow-eyebrow">ORDER SUMMARY</span>
                <h2 class="flow-title spaced">Cart totals</h2>

                <div class="cart-summary-row"><span>Subtotal</span><b>{{ $totals->subtotal->format() }}</b></div>
                @if (! $totals->discount->isZero())
                    <div class="cart-summary-row"><span>Discount</span><b>-{{ $totals->discount->format() }}</b></div>
                @endif
                <div class="cart-summary-row"><span>Delivery</span><span>{{ $totals->deliveryCharge->isZero() ? 'Calculated at checkout' : $totals->deliveryCharge->format() }}</span></div>
                @if (! $totals->tax->isZero())
                    <div class="cart-summary-row"><span>Tax</span><b>{{ $totals->tax->format() }}</b></div>
                @endif
                <div class="cart-summary-row"><span>Coupon</span><a href="{{ route('checkout') }}#coupon">{{ $cart->coupon?->code ?? 'Apply at checkout' }}</a></div>
                <div class="cart-summary-row total"><span>Estimated total</span><b>{{ $totals->total->format() }}</b></div>

                <a class="flow-btn block" href="{{ route('checkout') }}">PROCEED TO CHECKOUT &rarr;</a>
                <p class="flow-fineprint">{{ setting('checkout.notice_text') }}</p>
                <p class="flow-fineprint">{{ $paymentNotice }}</p>
            </aside>
        </div>
    @endif
</div>
