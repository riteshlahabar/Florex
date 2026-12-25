{{-- One variant's stock: the figures, the form that changes them, and the history. --}}
@php
    use Florex\Catalog\Enums\StockAdjustment;
    use Florex\Catalog\Enums\VariantUnit;
    $title = trim($variant->product?->name.' - '.$variant->name, ' -');
@endphp

<x-admin.layout :title="'Stock: '.$title" :heading="$title"
                :breadcrumbs="['Catalogue' => null, 'Stock' => route('admin.catalog.stock.index'), $title => null]">
    <div class="row">
        <div class="col-xl-4">
            <x-admin.card title="Stock now" :sub="$variant->sku">
                <dl class="row mb-0">
                    <dt class="col-7 f-light fw-normal">Stock level</dt>
                    <dd class="col-5 text-end"><span class="badge {{ $level->badge() }}">{{ $level->label() }}</span></dd>
                    <dt class="col-7 f-light fw-normal">In stock</dt>
                    <dd class="col-5 text-end">{{ $variant->stock }}</dd>
                    <dt class="col-7 f-light fw-normal">Reserved for orders</dt>
                    <dd class="col-5 text-end">{{ $variant->reserved_stock }}</dd>
                    <dt class="col-7 f-light fw-normal">Available to sell</dt>
                    <dd class="col-5 text-end">{{ $variant->availableStock() }}</dd>
                    <dt class="col-7 f-light fw-normal">Unit</dt>
                    <dd class="col-5 text-end mb-0">{{ VariantUnit::of($variant->unit)->label() }}</dd>
                </dl>
            </x-admin.card>
        </div>

        <div class="col-xl-8">
            <x-admin.card title="Change stock">
                <form novalidate method="POST" action="{{ route('admin.catalog.stock.adjust', $variant) }}" class="theme-form">
                    @csrf
                    <div class="row g-3">
                        <x-admin.field name="adjustment" label="What happened" :required="true">
                            <select id="adjustment" class="form-select" name="adjustment" required
                                    @error('adjustment') aria-invalid="true" aria-describedby="adjustment-error" @enderror>
                                <option value="">Choose</option>
                                @foreach (StockAdjustment::cases() as $choice)
                                    <option value="{{ $choice->value }}" @selected(old('adjustment') === $choice->value)>{{ $choice->label() }}</option>
                                @endforeach
                            </select>
                        </x-admin.field>
                        <x-admin.field name="quantity" label="Quantity" :required="true" help="How many units to add or take out.">
                            <input id="quantity" class="form-control" name="quantity" inputmode="numeric" required value="{{ old('quantity') }}"
                                   @error('quantity') aria-invalid="true" aria-describedby="quantity-error" @enderror>
                        </x-admin.field>
                        <x-admin.field name="reason" label="Reason" :required="true" help="e.g. Morning delivery from the farm">
                            <input id="reason" class="form-control" name="reason" maxlength="255" required value="{{ old('reason') }}"
                                   @error('reason') aria-invalid="true" aria-describedby="reason-error" @enderror>
                        </x-admin.field>
                        <x-admin.field name="remarks" label="Remarks">
                            <input id="remarks" class="form-control" name="remarks" maxlength="500" value="{{ old('remarks') }}"
                                   @error('remarks') aria-invalid="true" aria-describedby="remarks-error" @enderror>
                        </x-admin.field>
                    </div>
                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary">Save stock change</button>
                        <a href="{{ route('admin.catalog.stock.index') }}" class="btn btn-light">Back to stock</a>
                    </div>
                </form>
            </x-admin.card>
        </div>
    </div>

    <h5 class="mb-3">Stock history</h5>
    <livewire:admin.catalog.stock-movements-table :variant-id="$variant->id" />
</x-admin.layout>
