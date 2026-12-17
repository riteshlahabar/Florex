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

<x-admin.card title="Variants">
    @if ($product->variants->where('is_active', true)->isEmpty())
        <div class="alert alert-light-warning txt-warning" role="alert">
            This product has no active variant, so it has no price. The shop shows it as
            unavailable &mdash; nobody can buy it.
        </div>
    @endif

    @if ($product->variants->isNotEmpty())
        <div class="table-responsive mb-4">
            <table class="table table-hover">
                <thead class="bg-primary">
                    <tr>
                        <th scope="col">Variant</th>
                        <th scope="col">Default</th>
                        <th scope="col">Status</th>
                        <th scope="col"></th>
                    </tr>
                </thead>
                <tbody>
                @foreach ($product->variants as $variant)
                    <tr>
                        <td colspan="2">
                            @php
                                $price = \Florex\Catalog\Data\DisplayPrice::forVariant($variant);
                            @endphp
                            <form method="POST" action="{{ route('admin.catalog.products.variants.update', [$product, $variant]) }}" enctype="multipart/form-data" data-price-form>
                                @csrf
                                @method('PATCH')
                                <div class="row g-2">
                                    <div class="col-md-3">
                                        <label class="form-label" for="v-name-{{ $variant->id }}">Name <span class="txt-danger">*</span></label>
                                        <input id="v-name-{{ $variant->id }}" class="form-control form-control-sm" name="name" value="{{ $variant->name }}" required>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label" for="v-sku-{{ $variant->id }}">SKU <span class="txt-danger">*</span></label>
                                        <input id="v-sku-{{ $variant->id }}" class="form-control form-control-sm" name="sku" value="{{ $variant->sku }}" required>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label" for="v-price-{{ $variant->id }}">Selling &#8377; <span class="txt-danger">*</span></label>
                                        {{-- Rupees, not paise: 79500 in a price box is a typo waiting to happen. --}}
                                        <input id="v-price-{{ $variant->id }}" class="form-control form-control-sm" name="price" data-selling
                                               value="{{ $variant->price_paise->rupees() }}" inputmode="decimal" required>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label" for="v-mrp-{{ $variant->id }}">MRP &#8377; <span class="txt-danger">*</span></label>
                                        <input id="v-mrp-{{ $variant->id }}" class="form-control form-control-sm" name="mrp" data-mrp
                                               value="{{ $variant->mrp_paise?->rupees() }}" inputmode="decimal" required>
                                    </div>
                                    <div class="col-md-1">
                                        <label class="form-label" for="v-stock-{{ $variant->id }}">In stock</label>
                                        {{--
                                            Units, and only indicative: rule 5
                                            means FLOREX confirms real stock per
                                            order, so a 0 here never stops
                                            anyone buying. It drops by the
                                            quantity sold when an order is
                                            confirmed, and crossing the
                                            low-stock level alerts operations.
                                        --}}
                                        <input id="v-stock-{{ $variant->id }}" class="form-control form-control-sm" name="stock"
                                               value="{{ $variant->stock }}" inputmode="numeric">
                                    </div>
                                    <div class="col-md-1">
                                        <label class="form-label" for="v-order-{{ $variant->id }}">Order</label>
                                        <input id="v-order-{{ $variant->id }}" class="form-control form-control-sm" name="sort_order"
                                               value="{{ $variant->sort_order }}" inputmode="numeric">
                                    </div>
                                </div>
                                <div class="small mt-1" data-discount>
                                    Discount: {{ $price->mrp !== null && $price->mrp->paise > $price->price->paise ? '₹'.\App\Support\Money::fromPaise($price->mrp->paise - $price->price->paise)->rupees().' ('.$price->discountPercent.'%)' : 'none' }}
                                    @if ($product->tax_rate_bp > 0)
                                        &middot; with {{ $product->tax_rate_bp / 100 }}% tax the customer pays
                                        ₹{{ \App\Support\Money::fromPaise($price->price->paise + intdiv($price->price->paise * $product->tax_rate_bp + 5000, 10000))->rupees() }}
                                    @endif
                                </div>
                                <div class="d-flex align-items-center gap-3 mt-2">
                                    @if ($variant->image)
                                        <img src="{{ asset($variant->image) }}" alt="" width="48" height="48" class="b-r-10 border object-fit-cover">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="v-remove-image-{{ $variant->id }}" name="remove_image" value="1">
                                            <label class="form-check-label" for="v-remove-image-{{ $variant->id }}">Remove image</label>
                                        </div>
                                    @endif
                                    <label class="form-label mb-0" for="v-image-{{ $variant->id }}">{{ $variant->image ? 'Replace image' : 'Variant image (optional)' }}</label>
                                    <input id="v-image-{{ $variant->id }}" class="form-control form-control-sm w-auto" type="file" name="image_file" accept="image/jpeg,image/png,image/webp">
                                </div>
                                <div class="form-check form-switch mt-2">
                                    <input class="form-check-input" id="v-default-{{ $variant->id }}" type="checkbox" role="switch"
                                           name="is_default" value="1" @checked($variant->is_default)>
                                    <label class="form-check-label" for="v-default-{{ $variant->id }}">This is the price the shop quotes</label>
                                </div>
                                {{--
                                    is_active is deliberately absent: the toggle
                                    beside it owns that, and the Form Request
                                    only applies a flag that was submitted, so
                                    editing a price cannot take a variant off
                                    sale.
                                --}}
                                <button type="submit" class="btn btn-sm btn-outline-primary mt-2">Save variant</button>
                            </form>
                        </td>
                        <td>
                            <span class="badge {{ $variant->is_active ? 'badge-light-success' : 'badge-light-secondary' }}">
                                {{ $variant->is_active ? 'On sale' : 'Off sale' }}
                            </span>
                            @if ($variant->stock <= $lowStockThreshold)
                                <span class="badge badge-light-danger" title="At or below the low-stock level of {{ $lowStockThreshold }}">
                                    {{ $variant->stock }} left
                                </span>
                            @endif
                        </td>
                        <td class="text-nowrap">
                            <form method="POST" action="{{ route('admin.catalog.products.variants.toggle', [$product, $variant]) }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm {{ $variant->is_active ? 'btn-outline-danger' : 'btn-success' }}">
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

    <h5 class="mb-3">Add a variant</h5>
    <form method="POST" action="{{ route('admin.catalog.products.variants.store', $product) }}" class="theme-form" enctype="multipart/form-data" data-price-form>
        @csrf
        <div class="row g-3">
            <x-admin.field name="name" label="Name" :required="true" col="col-md-3" help='e.g. "Bunch of 12"'>
                <input id="name" class="form-control" name="name" value="{{ old('name') }}" required
                       aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}">
            </x-admin.field>
            <x-admin.field name="sku" label="SKU" :required="true" col="col-md-3">
                <input id="sku" class="form-control" name="sku" value="{{ old('sku') }}" required
                       aria-invalid="{{ $errors->has('sku') ? 'true' : 'false' }}">
            </x-admin.field>
            <x-admin.field name="mrp" label="MRP &#8377;" :required="true" col="col-md-2" help="Original price.">
                <input id="mrp" class="form-control" name="mrp" value="{{ old('mrp') }}" inputmode="decimal" required data-mrp
                       aria-invalid="{{ $errors->has('mrp') ? 'true' : 'false' }}">
            </x-admin.field>
            <x-admin.field name="price" label="Selling price &#8377;" :required="true" col="col-md-2" help="Before tax.">
                <input id="price" class="form-control" name="price" value="{{ old('price') }}" inputmode="decimal" required data-selling
                       aria-invalid="{{ $errors->has('price') ? 'true' : 'false' }}">
            </x-admin.field>
            <x-admin.field name="stock" label="In stock" col="col-md-2" help="Units on hand.">
                <input id="stock" class="form-control" name="stock" value="{{ old('stock', 0) }}" inputmode="numeric"
                       aria-invalid="{{ $errors->has('stock') ? 'true' : 'false' }}">
            </x-admin.field>

            <div class="col-12">
                {{-- A helper only: it fills the selling price from MRP. Nothing extra is stored - the discount is always worked out from MRP and selling price. --}}
                <div class="d-flex flex-wrap align-items-end gap-2 mb-2">
                    <div>
                        <label class="form-label" for="discount-helper">Or set a discount</label>
                        <input id="discount-helper" class="form-control form-control-sm" inputmode="decimal" data-discount-value placeholder="e.g. 10">
                    </div>
                    <select class="form-select form-select-sm w-auto" data-discount-type aria-label="Discount type">
                        <option value="percent">% off MRP</option>
                        <option value="amount">&#8377; off MRP</option>
                    </select>
                    <button type="button" class="btn btn-sm btn-outline-primary" data-discount-apply>Fill selling price</button>
                </div>
                <div class="small mb-2" data-discount></div>
                <x-admin.image-upload name="image" label="Variant image" col="col-md-6" help="Optional. JPG, PNG or WebP, up to 4 MB." />
            </div>

            <div class="col-12">
                <div class="form-check form-switch">
                    <input class="form-check-input" id="new_is_default" type="checkbox" role="switch" name="is_default" value="1" @checked(old('is_default'))>
                    <label class="form-check-label" for="new_is_default">Make this the price the shop quotes</label>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" id="new_is_active" type="checkbox" role="switch" name="is_active" value="1" @checked(old('is_active', true))>
                    <label class="form-check-label" for="new_is_active">On sale</label>
                </div>
            </div>
        </div>
        <div class="mt-4">
            <button type="submit" class="btn btn-success">Add variant</button>
        </div>
    </form>
</x-admin.card>

<script>
    // Live discount while typing, and the "set a discount" helper. Display only.
    (function () {
        function rupees(value) { const n = parseFloat(value); return isNaN(n) ? null : n; }
        function refresh(form) {
            const mrp = rupees(form.querySelector('[data-mrp]')?.value);
            const selling = rupees(form.querySelector('[data-selling]')?.value);
            const out = form.querySelector('[data-discount]');
            if (!out || mrp === null || selling === null) { return; }
            const off = Math.max(0, mrp - selling);
            out.textContent = off > 0 && mrp > 0
                ? 'Discount: ₹' + off.toFixed(2) + ' (' + Math.floor(off * 100 / mrp) + '%)'
                : 'Discount: none';
        }
        document.querySelectorAll('[data-price-form]').forEach(function (form) {
            form.addEventListener('input', function () { refresh(form); });
            const apply = form.querySelector('[data-discount-apply]');
            if (apply) {
                apply.addEventListener('click', function () {
                    const mrp = rupees(form.querySelector('[data-mrp]').value);
                    const value = rupees(form.querySelector('[data-discount-value]').value);
                    if (mrp === null || value === null) { return; }
                    const percent = form.querySelector('[data-discount-type]').value === 'percent';
                    const selling = Math.max(0, percent ? mrp * (100 - value) / 100 : mrp - value);
                    form.querySelector('[data-selling]').value = selling.toFixed(2);
                    refresh(form);
                });
            }
        });
    })();
</script>
