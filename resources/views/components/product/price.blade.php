{{--
 | THE single place money is formatted on the storefront.
 |
 | Renders through App\Support\Money, so Indian digit grouping and the rupee
 | symbol are identical everywhere and no float can creep into a price.
 | Nothing else in a storefront view may format currency.
 |
 | Accepts either a Money object or raw integer paise: the *_paise columns are
 | MoneyCast on the catalogue models but arrive as plain integers from some
 | callers, and a component that took only one of the two would push `->paise`
 | unwrapping back out into the views.
 |
 | It does NOT work out the discount percentage. That belongs to
 | Catalog\Actions\GetDisplayPriceAction, which is shared with the API, and is
 | passed in as `discountPercent` - so the web and the app can never advertise
 | different savings on the same flower. Omit it and the MRP is struck through
 | without a badge, which is what the variant list wants. `unit` (a VariantUnit
 | or its key) adds "/ bundle" after the price: the price is for one unit.
 --}}
@props([
    'paise',
    'mrpPaise' => null,
    'discountPercent' => null,
    'unit' => null,
])

@php
    use App\Support\Money;
    use Florex\Catalog\Enums\VariantUnit;

    $toMoney = static fn (mixed $value): ?Money => match (true) {
        $value instanceof Money => $value,
        is_numeric($value) => Money::fromPaise((int) $value),
        default => null,
    };

    $price = $toMoney($paise);
    $mrp = $toMoney($mrpPaise);

    // Only strike through an MRP that is genuinely higher than the price.
    $showMrp = $price !== null && $mrp !== null && $mrp->paise > $price->paise;
@endphp

@if ($price !== null)
    <div {{ $attributes->merge(['class' => 'product-price']) }}>
        <strong>{{ $price->format() }}</strong>
        @if ($unit !== null)<span class="price-unit">/ {{ VariantUnit::of($unit)->label() }}</span>@endif

        @if ($showMrp)
            <del>{{ $mrp->format() }}</del>

            @if ((int) $discountPercent > 0)
                <span class="discount-badge">{{ (int) $discountPercent }}% OFF</span>
            @endif
        @endif
    </div>
@endif
