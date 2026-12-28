{{-- The product's own booking rules, and the first date BookingRules allows. --}}
@props(['product', 'earliest' => null])

@php
    use Florex\Delivery\Enums\DateRule;
    $today = \App\Support\Dates::today()->format('Y-m-d');
    $dates = \Florex\Catalog\Support\DateList::format(array_values(array_filter(
        $product->delivery_dates ?? [],
        fn (string $date): bool => $date >= $today,
    )));
    $lines = array_filter([
        $earliest === null ? 'No delivery date is open for this product at the moment.' : "Earliest delivery date: {$earliest}.",
        $product->lead_time_days > 0 ? "Needs {$product->lead_time_days} ".\Illuminate\Support\Str::plural('day', $product->lead_time_days).' to prepare.' : null,
        $dates !== '' && $product->delivery_date_rule === DateRule::Only ? "Delivered only on {$dates}." : null,
        $dates !== '' && $product->delivery_date_rule === DateRule::Except ? "Not delivered on {$dates}." : null,
    ]);
@endphp

@foreach ($lines as $line)
    <p class="delivery-note">{{ $line }}</p>
@endforeach
