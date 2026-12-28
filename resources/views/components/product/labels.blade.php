{{-- The labels staff put on a product: Seasonal, Popular, Best selling. --}}
@props(['product'])

@if ($product->labels() !== [])
    <div class="product-labels">
        @foreach ($product->labels() as $label)
            <span>{{ $label->label() }}</span>
        @endforeach
    </div>
@endif
