{{--
    Packing slip: a page to print or save as PDF from the browser. It goes into
    the parcel, so no prices, no payment details and no internal notes.
--}}
@php
    use App\Support\Dates;
    use Florex\Catalog\Enums\VariantUnit;
    use Florex\Orders\Support\OrderAwaitsPayment;

    $brand = setting('brand.name') ?: 'FLOREX';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Packing slip {{ $order->order_number }} | {{ $brand }}</title>
    @vite('resources/scss/admin/style.scss')
    <style>
        body { background: #fff; }
        @page { margin: 12mm; }
    </style>
</head>
<body>
<div class="container py-4">
    <div class="d-flex justify-content-end gap-2 mb-4 d-print-none">
        <a href="{{ route('admin.orders.show', $order->order_number) }}" class="btn btn-light">Back to order</a>
        <button type="button" class="btn btn-primary" onclick="window.print()">Print</button>
    </div>

    <div class="d-flex justify-content-between align-items-start gap-3 border-bottom pb-3 mb-3">
        <div>
            <h4 class="mb-1">{{ $brand }}</h4>
            @if (setting('contact.phone'))<p class="mb-0">{{ setting('contact.phone') }}</p>@endif
        </div>
        <div class="text-end">
            <h4 class="mb-1">Packing slip</h4>
            <p class="mb-0"><strong>{{ $order->order_number }}</strong><br>{{ OrderAwaitsPayment::label($order) }}</p>
        </div>
    </div>

    <div class="row mb-3">
        <div class="col-6">
            <h6>Deliver to</h6>
            <p class="mb-0">
                <strong>{{ $order->recipient_name }}</strong><br>
                {{ $order->recipient_phone }}<br>
                <x-address-lines :of="$order" />
            </p>
        </div>
        <div class="col-6 text-end">
            <h6>Delivery</h6>
            <p class="mb-2"><strong>{{ Dates::date($order->delivery_date) }}</strong><br>{{ $order->slot?->label }}</p>
            <p class="mb-0">Placed {{ Dates::dateTime($order->placed_at) }}</p>
        </div>
    </div>

    <table class="table table-bordered">
        <thead>
            <tr>
                <th scope="col">Item</th>
                <th scope="col">SKU</th>
                <th scope="col" class="text-end">Quantity</th>
            </tr>
        </thead>
        <tbody>
        @foreach ($order->items as $item)
            <tr>
                <td>{{ $item->product_name }}@if ($item->variant_name) <br>{{ $item->variant_name }}@endif</td>
                <td>{{ $item->sku }}</td>
                <td class="text-end">{{ VariantUnit::of($item->unit)->quantity($item->quantity) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    @if ($order->special_instructions)
        <p class="mb-0"><strong>Instructions:</strong> {{ $order->special_instructions }}</p>
    @endif
</div>
</body>
</html>
