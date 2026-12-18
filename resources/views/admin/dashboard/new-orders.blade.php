{{--
    New orders (rule 5): the newest orders waiting for a decision - cash on
    delivery, or online and already paid (ListNewOrdersAction). An unpaid online
    order is waiting for its payment and is not listed. Confirm and Cancel open
    the shared popups (admin.orders.modals.confirm / .actions); after either the
    page comes back here and the order has left the card. Admins without the
    orders.confirm ability see the list without the buttons.

    $newOrders             Collection<Order>, newest first, at most ListNewOrdersAction::LIMIT
    $awaitingConfirmation  how many are waiting in all
--}}
@php
    $canDecide = auth('admin')->user()?->can(\Florex\Admin\Enums\AdminAbility::ConfirmOrders->value) ?? false;
    $viewAll = route('admin.orders.index', ['filters' => ['status' => \Florex\Orders\Enums\OrderStatus::AwaitingConfirmation->value]]);
@endphp

<x-admin.card id="new-orders" title="New orders" body-class="p-0"
              :sub="$awaitingConfirmation === 0
                  ? 'Nothing is waiting for a decision.'
                  : $awaitingConfirmation.' '.\Illuminate\Support\Str::plural('order', $awaitingConfirmation).' waiting for you to confirm or cancel, newest first.'">
    <x-slot:actions>
        <a href="{{ $viewAll }}" class="btn btn-outline-primary btn-sm">View all</a>
    </x-slot:actions>

    @if ($newOrders->isEmpty())
        <p class="f-light mb-0 p-4">No new orders. Every cash-on-delivery and paid order has been confirmed or cancelled.</p>
    @else
        <div class="table-responsive">
            <table class="table table-hover mb-0 new-orders-table">
                <thead class="bg-primary">
                    <tr>
                        <th scope="col">Order</th>
                        <th scope="col">Placed</th>
                        <th scope="col">Delivery</th>
                        <th scope="col">Recipient</th>
                        <th scope="col">Items</th>
                        <th scope="col" class="text-end">Total</th>
                        @if ($canDecide)<th scope="col" class="text-end">Decision</th>@endif
                    </tr>
                </thead>
                <tbody>
                @foreach ($newOrders as $order)
                    <tr>
                        <td><a href="{{ route('admin.orders.show', $order->order_number) }}"><strong>{{ $order->order_number }}</strong></a></td>
                        <td>{{ \App\Support\Dates::dateTime($order->placed_at) }}</td>
                        <td>
                            {{ \App\Support\Dates::date($order->delivery_date) }}<br>
                            <small class="f-light">{{ $order->slot?->label }}</small>
                        </td>
                        <td>
                            {{ $order->recipient_name }}<br>
                            <small class="f-light">{{ $order->recipient_phone }}</small>
                        </td>
                        <td>
                            <small>
                                @foreach ($order->items as $item)
                                    {{ $item->quantity }} &times; {{ $item->product_name }}@if ($item->variant_name) <span class="f-light">({{ $item->variant_name }})</span>@endif<br>
                                @endforeach
                            </small>
                        </td>
                        <td class="text-end">
                            {{ $order->total_paise->format() }}<br>
                            <small class="f-light">{{ $order->payment_method->label() }}@if ($order->payment_status === \Florex\Orders\Enums\PaymentStatus::Paid) &middot; paid @endif</small>
                        </td>
                        @if ($canDecide)
                            <td class="text-end">
                                <div class="d-inline-flex flex-wrap justify-content-end gap-2">
                                    <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#order-confirm-modal"
                                            data-order-key="{{ $order->id }}" data-order-number="{{ $order->order_number }}">Confirm order</button>
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#order-cancel-modal"
                                            data-order-key="{{ $order->order_number }}" data-order-number="{{ $order->order_number }}"
                                            data-title="Cancel order" data-reason="" data-submit-label="Cancel order">Cancel order</button>
                                </div>
                            </td>
                        @endif
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if ($awaitingConfirmation > $newOrders->count())
            <div class="p-3 text-center border-top">
                <a href="{{ $viewAll }}" class="f-w-500">View all orders awaiting confirmation</a>
            </div>
        @endif
    @endif
</x-admin.card>
