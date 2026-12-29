{{-- What the flower is, as far as staff filled it in. --}}
@props(['product'])

@php
    $facts = array_filter([
        'Flower type' => $product->flower_type,
        'Variety' => $product->variety,
        'Grade' => $product->grade,
    ], filled(...));
@endphp

@if ($facts !== [])
    <dl class="product-facts">
        @foreach ($facts as $name => $value)
            <dt>{{ $name }}</dt>
            <dd>{{ $value }}</dd>
        @endforeach
    </dl>
@endif
