{{--
 | An order status as the prototype's pill: green once delivered, grey for an
 | order that ended without delivery, amber for everything still under way.
 | The wording is admin-managed, so the client can reword it;
 | awaiting_confirmation must never read as confirmed - business rule 5.
 |
 | `base` switches between the account pages' `.pill` and the dashboard's
 | `.order-status`.
 --}}
@props(['status', 'base' => 'pill', 'order' => null])

@php
    $tone = match ($status) {
        \Florex\Orders\Enums\OrderStatus::Delivered,
        \Florex\Orders\Enums\OrderStatus::Completed => $base === 'pill' ? '' : 'delivered',
        \Florex\Orders\Enums\OrderStatus::Rejected,
        \Florex\Orders\Enums\OrderStatus::Cancelled,
        \Florex\Orders\Enums\OrderStatus::Expired => $base === 'pill' ? 'neutral' : 'ended',
        default => $base === 'pill' ? 'pending' : 'processing',
    };
@endphp

{{-- Given the order, an unpaid online order reads "awaiting payment". --}}
<span @class([$base, $tone])>{{ $order ? \Florex\Orders\Support\OrderAwaitsPayment::label($order) : \Florex\Orders\Support\OrderStatusLabel::for($status) }}</span>
