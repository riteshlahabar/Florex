{{--
    Variants, on the product's own edit screen.

    Prices are shown and entered in **rupees**; they are stored as integer
    paise and converted once, in ProductVariantRequest. Nothing on this page
    ever sees a float.

    One variant may be the default. Marking a second one default clears the
    first - SaveProductVariantAction does that in the same transaction, because
    GetDisplayPriceAction reads `firstWhere('is_default', true)` and with two
    defaults the price a customer is quoted depends on load order.
--}}
@php
    // Read through the settings cache, the way the helper is meant to be used,
    // so the badge threshold matches the one FlagLowStockAction alerts on.
    $lowStockThreshold = (int) setting('catalog.low_stock_threshold', '5');
@endphp

<div class="card" style="max-width:860px">
    <h2 style="margin-top:0">Variants</h2>

    @if ($product->variants->where('is_active', true)->isEmpty())
        <p class="flash" style="background:#fff8e6;border-color:var(--warn);color:var(--warn)">
            This product has no active variant, so it has no price. The shop shows it as
            unavailable &mdash; nobody can buy it.
        </p>
    @endif

    @if ($product->variants->isNotEmpty())
        <div class="scroll">
            <table>
                <thead>
                    <tr>
                        <th>Variant</th>
                        <th>Default</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                @foreach ($product->variants as $variant)
                    <tr>
                        <td colspan="2">
                            <form method="POST" action="{{ route('admin.catalog.products.variants.update', [$product, $variant]) }}">
                                @csrf
                                @method('PATCH')
                                <div class="row">
                                    <div class="field">
                                        <label for="v-name-{{ $variant->id }}">Name <span class="req">*</span></label>
                                        <input id="v-name-{{ $variant->id }}" name="name" value="{{ $variant->name }}" required>
                                    </div>
                                    <div class="field">
                                        <label for="v-sku-{{ $variant->id }}">SKU <span class="req">*</span></label>
                                        <input id="v-sku-{{ $variant->id }}" name="sku" value="{{ $variant->sku }}" required>
                                    </div>
                                    <div class="field" style="flex:0 1 130px">
                                        <label for="v-price-{{ $variant->id }}">Price &#8377; <span class="req">*</span></label>
                                        {{-- Rupees, not paise: 79500 in a price box is a typo waiting to happen. --}}
                                        <input id="v-price-{{ $variant->id }}" name="price"
                                               value="{{ $variant->price_paise->rupees() }}" inputmode="decimal" required>
                                    </div>
                                    <div class="field" style="flex:0 1 130px">
                                        <label for="v-mrp-{{ $variant->id }}">MRP &#8377;</label>
                                        <input id="v-mrp-{{ $variant->id }}" name="mrp"
                                               value="{{ $variant->mrp_paise?->rupees() }}" inputmode="decimal"
                                               placeholder="No discount">
                                    </div>
                                    <div class="field" style="flex:0 1 110px">
                                        <label for="v-stock-{{ $variant->id }}">In stock</label>
                                        {{--
                                            Units, and only indicative: rule 5
                                            means FLOREX confirms real stock per
                                            order, so a 0 here never stops
                                            anyone buying. It drops by the
                                            quantity sold when an order is
                                            confirmed, and crossing the
                                            low-stock level alerts operations.
                                        --}}
                                        <input id="v-stock-{{ $variant->id }}" name="stock"
                                               value="{{ $variant->stock }}" inputmode="numeric">
                                    </div>
                                    <div class="field" style="flex:0 1 90px">
                                        <label for="v-order-{{ $variant->id }}">Order</label>
                                        <input id="v-order-{{ $variant->id }}" name="sort_order"
                                               value="{{ $variant->sort_order }}" inputmode="numeric">
                                    </div>
                                </div>
                                <label>
                                    <input type="checkbox" name="is_default" value="1" @checked($variant->is_default)>
                                    This is the price the shop quotes
                                </label>
                                {{--
                                    is_active is deliberately absent: the toggle
                                    beside it owns that, and the Form Request
                                    only applies a flag that was submitted, so
                                    editing a price cannot take a variant off
                                    sale.
                                --}}
                                <button type="submit" style="margin-top:8px">Save variant</button>
                            </form>
                        </td>
                        <td>
                            <span class="pill {{ $variant->is_active ? 'on' : 'off' }}">
                                {{ $variant->is_active ? 'On sale' : 'Off sale' }}
                            </span>
                            @if ($variant->stock <= $lowStockThreshold)
                                <span class="pill off" title="At or below the low-stock level of {{ $lowStockThreshold }}">
                                    {{ $variant->stock }} left
                                </span>
                            @endif
                        </td>
                        <td>
                            <form method="POST" action="{{ route('admin.catalog.products.variants.toggle', [$product, $variant]) }}" class="inline">
                                @csrf
                                <button type="submit" class="{{ $variant->is_active ? 'no' : 'go' }}">
                                    {{ $variant->is_active ? 'Take off sale' : 'Put on sale' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <h2>Add a variant</h2>
    <form method="POST" action="{{ route('admin.catalog.products.variants.store', $product) }}">
        @csrf
        <div class="row">
            <x-admin.field name="name" label="Name" :required="true" help='e.g. "Bunch of 12"'>
                <input id="name" name="name" value="{{ old('name') }}" required
                       aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}">
            </x-admin.field>
            <x-admin.field name="sku" label="SKU" :required="true">
                <input id="sku" name="sku" value="{{ old('sku') }}" required
                       aria-invalid="{{ $errors->has('sku') ? 'true' : 'false' }}">
            </x-admin.field>
            <x-admin.field name="price" label="Price &#8377;" :required="true" width="140px">
                <input id="price" name="price" value="{{ old('price') }}" inputmode="decimal" required
                       aria-invalid="{{ $errors->has('price') ? 'true' : 'false' }}">
            </x-admin.field>
            <x-admin.field name="mrp" label="MRP &#8377;" width="140px" help="Leave empty for no discount.">
                <input id="mrp" name="mrp" value="{{ old('mrp') }}" inputmode="decimal"
                       aria-invalid="{{ $errors->has('mrp') ? 'true' : 'false' }}">
            </x-admin.field>
            <x-admin.field name="stock" label="In stock" width="140px" help="Units on hand. Does not stop orders.">
                <input id="stock" name="stock" value="{{ old('stock', 0) }}" inputmode="numeric"
                       aria-invalid="{{ $errors->has('stock') ? 'true' : 'false' }}">
            </x-admin.field>
        </div>
        <div class="field">
            <label>
                <input type="checkbox" name="is_default" value="1" @checked(old('is_default'))>
                Make this the price the shop quotes
            </label>
            <label>
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true))>
                On sale
            </label>
        </div>
        <button type="submit" class="go">Add variant</button>
    </form>
</div>
