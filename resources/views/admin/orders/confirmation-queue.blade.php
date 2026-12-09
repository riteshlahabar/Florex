<x-admin.layout title="Confirmation queue" :breadcrumbs="['Orders' => null, 'Confirmation queue' => null]">
    <x-admin.card title="Confirmation queue" body-class="p-0">
        <x-slot:sub>
            {{ $orders->total() }} {{ Str::plural('order', $orders->total()) }} awaiting confirmation.
            These customers have <strong>already paid</strong> &mdash; an order is not a sale until
            FLOREX accepts it, and rejecting one refunds the payment and releases the delivery slot.
        </x-slot:sub>

        @if ($orders->isEmpty())
            <div class="text-center py-5"><p class="f-light">Nothing waiting. Every paid order has been accepted or turned down.</p></div>
        @else
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="bg-primary">
                        <tr>
                            <th scope="col">Order</th>
                            <th scope="col">Placed</th>
                            <th scope="col">Delivery</th>
                            <th scope="col">Recipient</th>
                            <th scope="col" class="text-end">Total</th>
                            <th scope="col">Decision</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach ($orders as $order)
                        <tr>
                            <td>
                                <strong>{{ $order->order_number }}</strong><br>
                                <small class="f-light">
                                    @foreach ($order->items as $item)
                                        {{ $item->quantity }} &times; {{ $item->product_name }}<br>
                                    @endforeach
                                </small>
                            </td>
                            <td>{{ \App\Support\Dates::dateTime($order->placed_at) }}</td>
                            <td>
                                {{ \App\Support\Dates::date($order->delivery_date) }}<br>
                                <small class="f-light">{{ $order->slot?->label }}</small>
                            </td>
                            <td>
                                {{ $order->recipient_name }}<br>
                                <small class="f-light">{{ $order->recipient_phone }}<br>{{ $order->pincode }}</small>
                            </td>
                            <td class="text-end">{{ $order->total_paise->format() }}</td>
                            <td class="w-25">
                                <form method="POST" action="{{ route('admin.orders.confirm', $order) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-success">Confirm</button>
                                </form>
                                <button class="btn btn-sm btn-outline-danger" type="button" data-bs-toggle="collapse"
                                        data-bs-target="#reject-{{ $order->id }}" aria-expanded="false"
                                        aria-controls="reject-{{ $order->id }}">Reject</button>

                                {{--
                                    The reason is required and the customer is told it.
                                    "We could not accept your order" with no reason is
                                    worse than no message at all.
                                --}}
                                <div class="collapse" id="reject-{{ $order->id }}">
                                    <form method="POST" action="{{ route('admin.orders.reject', $order) }}" class="theme-form mt-2">
                                        @csrf
                                        <label class="form-label" for="reason-{{ $order->id }}">
                                            Reason <span class="txt-danger">*</span>
                                            <small class="f-light">(shown to the customer)</small>
                                        </label>
                                        <textarea id="reason-{{ $order->id }}" class="form-control" name="reason" rows="2" required
                                                  placeholder="e.g. Roses sold out at market this morning."></textarea>
                                        <button type="submit" class="btn btn-sm btn-danger mt-2">
                                            Reject and refund
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            <div class="p-3">{{ $orders->links() }}</div>
        @endif
    </x-admin.card>
</x-admin.layout>
