{{--
    Searchable multi-select of products, by name with the SKU as small
    secondary text. Lists the chosen categories' products, or every product
    when no category is chosen. The chips below are in the order chosen, which
    is the order the Offers page shows them.
--}}
@php($error = $fieldErrors['product_ids'] ?? null)

<div class="col-md-6" data-invalid="{{ $error ? 'true' : 'false' }}">
    <label class="form-label" for="product_search">Products <span class="txt-danger">*</span></label>

    <details class="border rounded" wire:ignore.self @if ($error) open @endif>
        <summary class="form-select" aria-describedby="product_ids-help">
            {{ count($chosenProducts) === 0 ? 'Choose products' : count($chosenProducts).' chosen' }}
        </summary>
        <div class="p-2">
            <input id="product_search" type="search" class="form-control form-control-sm mb-2" placeholder="Search by name or SKU"
                   wire:model.live.debounce.300ms="productSearch" autocomplete="off" maxlength="100" x-on:keydown.enter.prevent
                   aria-invalid="{{ $error ? 'true' : 'false' }}" aria-describedby="product_ids-error product_ids-help">
            <div role="group" aria-label="Products" class="overflow-auto" style="max-height: 15rem">
                @forelse ($productOptions as $product)
                    <div class="form-check" wire:key="product-option-{{ $product->id }}">
                        <input class="form-check-input" type="checkbox" id="product-option-{{ $product->id }}"
                               wire:click="toggleProduct({{ $product->id }})" @checked(in_array($product->id, $productIds, true))>
                        <label class="form-check-label" for="product-option-{{ $product->id }}">
                            {{ $product->name }} <small class="f-light">{{ $product->sku }}</small>@unless ($product->is_active) <span class="badge badge-light-secondary">Off</span>@endunless
                        </label>
                    </div>
                @empty
                    <p class="form-text mb-0">No product matches.</p>
                @endforelse
            </div>
            @if ($moreProducts)
                <p class="form-text mb-0">Showing the first {{ \Florex\Offers\Http\Livewire\Admin\OfferProductPicker::LIMIT }}, refine your search.</p>
            @endif
        </div>
    </details>

    <ul class="list-inline mt-2 mb-0" aria-label="Chosen products">
        @foreach ($chosenProducts as $product)
            <li class="list-inline-item mb-1" wire:key="product-chip-{{ $product->id }}">
                <span class="badge badge-light-primary d-inline-flex align-items-center gap-1">
                    {{ $product->name }}
                    <button type="button" class="btn-close" style="font-size: .55rem" aria-label="Remove {{ $product->name }}"
                            wire:click="toggleProduct({{ $product->id }})"></button>
                </span>
                <input type="hidden" name="product_ids[]" value="{{ $product->id }}">
            </li>
        @endforeach
    </ul>

    @if ($error)
        <div class="invalid-feedback d-block" id="product_ids-error" role="alert">{{ $error }}</div>
    @else
        <div class="form-text" id="product_ids-help">Shown on the Offers page in the order chosen. Inactive products stay hidden until switched on.</div>
    @endif
</div>
