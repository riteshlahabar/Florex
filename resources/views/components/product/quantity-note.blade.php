{{-- How many a variant is sold in, and the stems in one unit. Nothing when neither applies. --}}
@props(['variant' => null])

@php
    $note = trim(\Florex\Catalog\Support\QuantityRule::of($variant)->describe().' '.($variant?->stems_per_pack
        ? "{$variant->stems_per_pack} ".\Illuminate\Support\Str::plural('stem', $variant->stems_per_pack).' in each '.\Florex\Catalog\Enums\VariantUnit::of($variant->unit)->label().'.'
        : ''));
@endphp

@if ($note !== '')
    <p class="quantity-note">{{ $note }}</p>
@endif
