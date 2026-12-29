{{--
    One variant row of the product form.

    $key       the row's key in `variants[...]`
    $variant   the saved variant, or null for a new one
    $number    the row's position, shown in its heading
    $required  whether the browser should insist on the required fields
    $form, $defaultRow  from the including view
--}}
@php
    $row = 'variants.'.$key;
    $id = fn (string $field): string => "variants-{$key}-{$field}";
    $name = fn (string $field): string => "variants[{$key}][{$field}]";
    $invalid = fn (string $field): string => $form->hasError($row.'.'.$field) ? 'true' : 'false';
    $lowStock = (int) setting('catalog.low_stock_threshold', '5');
@endphp
<div class="border rounded mb-4" data-variant-row role="group" aria-label="Variant {{ $number }}">
    <div class="d-flex flex-wrap align-items-center gap-2 px-3 py-2 border-bottom bg-light" style="min-height: 52px">
        <h5 class="mb-0">Variant <span data-variant-number>{{ $number }}</span></h5>
        @if ($variant)
            <input type="hidden" name="{{ $name('id') }}" value="{{ $variant->id }}">
            <span class="badge {{ $variant->is_active ? 'badge-light-success' : 'badge-light-secondary' }}">{{ $variant->is_active ? 'On sale' : 'Off sale' }}</span>
            @if ($variant->stock <= $lowStock)
                <span class="badge badge-light-danger" title="At or below the low-stock level of {{ $lowStock }}">{{ $variant->stock }} left</span>
            @endif
            @if (auth('admin')->user()?->can('stock.manage'))
                <a class="small" href="{{ route('admin.catalog.stock.show', $variant) }}">Stock history</a>
            @endif
        @else
            <button type="button" class="btn btn-sm btn-outline-danger ms-auto" data-remove-variant hidden>Remove</button>
        @endif
    </div>
    <div class="p-3">
        @if ($form->hasError($row.'.id'))
            <div class="invalid-feedback d-block mb-2" data-invalid="true" role="alert">{{ $form->errors()->first($row.'.id') }}</div>
        @endif

        <div class="row g-3">
            <x-admin.field :form="$form" :name="$row.'.name'" :id="$id('name')" label="Name" :required="true" help='e.g. "Bunch of 12"'>
                <input id="{{ $id('name') }}" class="form-control" name="{{ $name('name') }}" maxlength="120" @required($required)
                       value="{{ $form->old($row.'.name', $variant?->name) }}" aria-invalid="{{ $invalid('name') }}" aria-describedby="{{ $id('name') }}-error">
            </x-admin.field>
            <x-admin.field :form="$form" :name="$row.'.sku'" :id="$id('sku')" label="SKU" :required="true" help="e.g. FLO-ROSE-010-M">
                <input id="{{ $id('sku') }}" class="form-control" name="{{ $name('sku') }}" maxlength="40" data-sku @required($required)
                       value="{{ $form->old($row.'.sku', $variant?->sku) }}" aria-invalid="{{ $invalid('sku') }}" aria-describedby="{{ $id('sku') }}-error">
            </x-admin.field>
            @php $unit = (string) $form->old($row.'.unit', \Florex\Catalog\Enums\VariantUnit::of($variant?->unit)->value); @endphp
            <x-admin.field :form="$form" :name="$row.'.unit'" :id="$id('unit')" label="Unit" :required="true" help="What one price buys. Stock counts these too.">
                <select id="{{ $id('unit') }}" class="form-select" name="{{ $name('unit') }}" @required($required)
                        aria-invalid="{{ $invalid('unit') }}" aria-describedby="{{ $id('unit') }}-error">
                    @foreach (\Florex\Catalog\Enums\VariantUnit::options() as $value => $label)
                        <option value="{{ $value }}" @selected($unit === $value)>{{ ucfirst($label) }}</option>
                    @endforeach
                </select>
            </x-admin.field>
            @foreach ([
                'min_quantity' => ['Minimum quantity', 'The fewest a customer can buy.', $variant?->min_quantity ?? 1],
                'quantity_step' => ['Quantity step', 'Goes up by this many: 5 after a minimum of 10 gives 10, 15, 20.', $variant?->quantity_step ?? 1],
                'stems_per_pack' => ['Stems per pack', 'Stems in one unit. Empty if it does not apply.', $variant?->stems_per_pack],
            ] as $field => [$label, $help, $saved])
                <x-admin.field :form="$form" :name="$row.'.'.$field" :id="$id($field)" :label="$label" :help="$help">
                    <input id="{{ $id($field) }}" class="form-control" name="{{ $name($field) }}" inputmode="numeric" data-whole
                           value="{{ $form->old($row.'.'.$field, $saved) }}" aria-invalid="{{ $invalid($field) }}" aria-describedby="{{ $id($field) }}-error">
                </x-admin.field>
            @endforeach
            <x-admin.field :form="$form" :name="$row.'.mrp'" :id="$id('mrp')" label="MRP ₹" :required="true" help="Original price, for one unit.">
                <input id="{{ $id('mrp') }}" class="form-control" name="{{ $name('mrp') }}" inputmode="decimal" data-mrp @required($required)
                       value="{{ $form->old($row.'.mrp', $variant?->mrp_paise?->rupees()) }}" aria-invalid="{{ $invalid('mrp') }}" aria-describedby="{{ $id('mrp') }}-error">
            </x-admin.field>
            <x-admin.field :form="$form" :name="$row.'.price'" :id="$id('price')" label="Selling price ₹" :required="true" help="For one unit, before tax.">
                <input id="{{ $id('price') }}" class="form-control" name="{{ $name('price') }}" inputmode="decimal" data-selling @required($required)
                       value="{{ $form->old($row.'.price', $variant?->price_paise->rupees()) }}" aria-invalid="{{ $invalid('price') }}" aria-describedby="{{ $id('price') }}-error">
            </x-admin.field>

            <div class="col-md-6 pt-md-4" data-discount-box hidden>
                {{-- Read-only: the discount is never entered or stored, only worked out from MRP and selling price (floored, as the shop shows it). --}}
                <span class="small" data-discount aria-live="polite"></span>
            </div>

            <x-admin.field :form="$form" :name="$row.'.stock'" :id="$id('stock')" label="In stock" help="Units on hand.">
                <input id="{{ $id('stock') }}" class="form-control" name="{{ $name('stock') }}" inputmode="numeric" data-whole
                       value="{{ $form->old($row.'.stock', $variant?->stock ?? 0) }}" aria-invalid="{{ $invalid('stock') }}" aria-describedby="{{ $id('stock') }}-error">
                @if ($variant)
                    {{-- An order may take stock while this page is open: only a number that was changed is saved. --}}
                    <input type="hidden" name="{{ $name('stock_was') }}" value="{{ $form->old($row.'.stock_was', $variant->stock) }}">
                @endif
            </x-admin.field>
            <x-admin.field :form="$form" :name="$row.'.sort_order'" :id="$id('sort_order')" label="Sort order" help="Lowest first.">
                <input id="{{ $id('sort_order') }}" class="form-control" name="{{ $name('sort_order') }}" inputmode="numeric" data-whole
                       value="{{ $form->old($row.'.sort_order', $variant?->sort_order ?? max($number - 1, 0)) }}" aria-invalid="{{ $invalid('sort_order') }}" aria-describedby="{{ $id('sort_order') }}-error">
            </x-admin.field>

            @include('admin.catalog.products.variant-photos')
            <div class="col-md-6">
                <span class="form-label d-block">Shop settings</span>
                <div class="form-check">
                    <input class="form-check-input" id="{{ $id('default') }}" type="radio" name="default_variant" value="{{ $key }}" @checked((string) $defaultRow === (string) $key)>
                    <label class="form-check-label" for="{{ $id('default') }}">Default &mdash; the shop shows this price</label>
                </div>
                <div class="form-check form-switch">
                    <input type="hidden" name="{{ $name('is_active') }}" value="0">
                    <input class="form-check-input" id="{{ $id('is_active') }}" type="checkbox" role="switch" name="{{ $name('is_active') }}" value="1"
                           @checked($form->old($row.'.is_active', $variant?->is_active ?? true))>
                    <label class="form-check-label" for="{{ $id('is_active') }}">On sale</label>
                </div>
                @if ($variant)
                    <div class="form-text">To stop selling this variant, turn "On sale" off. It is kept for past orders.</div>
                @endif
            </div>
        </div>
    </div>
</div>
