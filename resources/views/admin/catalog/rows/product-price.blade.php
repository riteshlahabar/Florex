{{-- The products table's price cell. `$display` comes from GetDisplayPriceAction via View\Components\DisplayPrice. --}}
@if ($display === null)
    {{-- Unbuyable, and the shop says nothing about it. --}}
    <span class="badge badge-light-warning">No live price</span>
@else
    {{ $display->price->format() }} <small class="f-light">/ {{ \Florex\Catalog\Enums\VariantUnit::of($display->variant->unit)->label() }}</small>
    @if ($display->hasDiscount())
        <br><small class="f-light">{{ $display->mrp->format() }} &middot; {{ $display->discountPercent }}% off</small>
    @endif
@endif
