{{--
 | Star rating. Reads the product's denormalised aggregates, so it costs no
 | query. A product with no approved reviews renders nothing rather than an
 | empty five-star row that would read as a zero score.
 --}}
@props(['average' => 0, 'count' => 0])

@php
    $average = (float) $average;
    $count = (int) $count;
    $filled = (int) round($average);
@endphp

@if ($count > 0)
    <div class="stars">
        <span aria-hidden="true">{{ str_repeat('★', $filled) }}{{ str_repeat('☆', 5 - $filled) }}</span>
        <span class="rating-value">{{ number_format($average, 1) }}</span>
        <span class="rating-count">({{ $count }})</span>
        <span class="sr-only">Rated {{ number_format($average, 1) }} out of 5 from {{ $count }} reviews</span>
    </div>
@endif
