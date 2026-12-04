<x-admin.layout title="Confirmation queue" :queue-count="$orders->total()">
    <h1>Confirmation queue</h1>
    <p class="sub">
        {{ $orders->total() }} {{ Str::plural('order', $orders->total()) }} awaiting confirmation.
        These customers have <strong>already paid</strong> &mdash; an order is not a sale until
        FLOREX accepts it, and rejecting one refunds the payment and releases the delivery slot.
    </p>

    @if ($orders->isEmpty())
        <p>Nothing waiting. Every paid order has been accepted or turned down.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Placed</th>
                    <th>Delivery</th>
                    <th>Recipient</th>
                    <th>Total</th>
                    <th>Decision</th>
                </tr>
            </thead>
            <tbody>
            @foreach ($orders as $order)
                <tr>
                    <td>
                        <strong>{{ $order->order_number }}</strong><br>
                        <span class="sub">
                            @foreach ($order->items as $item)
                                {{ $item->quantity }} &times; {{ $item->product_name }}<br>
                            @endforeach
                        </span>
                    </td>
                    <td>{{ \App\Support\Dates::dateTime($order->placed_at) }}</td>
                    <td>
                        {{ \App\Support\Dates::date($order->delivery_date) }}<br>
                        <span class="sub">{{ $order->slot?->label }}</span>
                    </td>
                    <td>
                        {{ $order->recipient_name }}<br>
                        <span class="sub">{{ $order->recipient_phone }}<br>{{ $order->pincode }}</span>
                    </td>
                    <td>{{ $order->total_paise->format() }}</td>
                    <td style="min-width:260px">
                        <form method="POST" action="{{ route('admin.orders.confirm', $order) }}" class="inline">
                            @csrf
                            <button type="submit" class="go">Confirm</button>
                        </form>

                        {{--
                            The reason is required and the customer is told it.
                            "We could not accept your order" with no reason is
                            worse than no message at all.
                        --}}
                        <details style="margin-top:8px">
                            <summary>Reject</summary>
                            <form method="POST" action="{{ route('admin.orders.reject', $order) }}" style="margin-top:6px">
                                @csrf
                                <label for="reason-{{ $order->id }}">
                                    Reason <span class="req">*</span>
                                    <span class="sub">(shown to the customer)</span>
                                </label>
                                <textarea id="reason-{{ $order->id }}" name="reason" rows="2" required
                                          placeholder="e.g. Roses sold out at market this morning."></textarea>
                                <button type="submit" class="no" style="margin-top:6px">
                                    Reject and refund
                                </button>
                            </form>
                        </details>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>

        <div style="margin-top:16px">{{ $orders->links() }}</div>
    @endif
</x-admin.layout>
