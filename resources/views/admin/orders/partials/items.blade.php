{{-- The order's snapshotted lines and the charges actually made. --}}
<x-admin.card title="Items" body-class="p-0">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="bg-primary">
                <tr>
                    <th scope="col">Item</th>
                    <th scope="col" class="text-end">Qty</th>
                    <th scope="col" class="text-end">Unit</th>
                    <th scope="col" class="text-end">Line</th>
                </tr>
            </thead>
            <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->product_name }} <small class="f-light">{{ $item->variant_name }}</small></td>
                    <td class="text-end">{{ $item->quantity }}</td>
                    <td class="text-end">{{ $item->unit_price_paise->format() }}</td>
                    <td class="text-end">{{ $item->line_total_paise->format() }}</td>
                </tr>
            @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" class="text-end f-light fw-normal">Subtotal</td>
                    <td class="text-end fw-normal">{{ $order->subtotal_paise->format() }}</td>
                </tr>
                <tr>
                    <td colspan="3" class="text-end f-light fw-normal">Discount @if ($order->coupon)({{ $order->coupon->code }})@endif</td>
                    <td class="text-end fw-normal">{{ $order->discount_paise->format() }}</td>
                </tr>
                <tr>
                    <td colspan="3" class="text-end f-light fw-normal">Delivery</td>
                    <td class="text-end fw-normal">{{ $order->delivery_charge_paise->format() }}</td>
                </tr>
                <tr>
                    <td colspan="3" class="text-end f-light fw-normal">Tax</td>
                    <td class="text-end fw-normal">{{ $order->tax_paise->format() }}</td>
                </tr>
                <tr>
                    <th scope="row" colspan="3" class="text-end">Total</th>
                    <th class="text-end">{{ $order->total_paise->format() }}</th>
                </tr>
            </tfoot>
        </table>
    </div>
</x-admin.card>
