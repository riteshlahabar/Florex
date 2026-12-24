{{--
    New orders (rule 5): the newest paid orders nobody has started yet
    (ListNewOrdersAction). An unpaid order is waiting for its payment and is not
    listed. The payment confirms an order, so the button starts it (the next
    fulfilment step); only an order paid before that was automatic still offers
    Confirm. The buttons open the shared popups (admin.orders.modals.confirm /
    .actions) and the page comes back here. Admins without the abilities see
    the list without the buttons.

    $newOrders       Collection<Order>, newest first, at most ListNewOrdersAction::LIMIT
    $newOrdersCount  how many there are in all
--}}
@php
    use Florex\Admin\Enums\AdminAbility;
    use Florex\Orders\Enums\OrderStatus;

    $admin = auth('admin')->user();
    $canDecide = $admin?->can(AdminAbility::ConfirmOrders->value) ?? false;
    $canStart = $admin?->can(AdminAbility::FulfilOrders->value) ?? false;
    $startLabel = \Florex\Orders\Support\OrderStatusLabel::for(OrderStatus::Processing);
    $viewAll = route('admin.orders.index', ['filters' => ['status' => OrderStatus::Confirmed->value]]);
@endphp

<x-admin.card id="new-orders" title="New orders" body-class="p-0"
              :sub="$newOrdersCount === 0
                  ? 'No paid order is waiting to be started.'
                  : $newOrdersCount.' paid '.\Illuminate\Support\Str::plural('order', $newOrdersCount).' waiting for you to start, newest first.'">
    <x-slot:actions>
        <a href="{{ $viewAll }}" class="btn btn-outline-primary btn-sm">View all</a>
    </x-slot:actions>

    @if ($newOrders->isEmpty())
        <p class="f-light mb-0 p-4">No new orders. Every paid order has been started or cancelled.</p>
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
                        @if ($canDecide || $canStart)<th scope="col" class="text-end">Decision</th>@endif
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
                        @if ($canDecide || $canStart)
                            <td class="text-end">
                                <div class="d-inline-flex flex-wrap justify-content-end gap-2">
                                    @if ($canDecide && $order->status === OrderStatus::AwaitingConfirmation)
                                        <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#order-confirm-modal"
                                                data-order-key="{{ $order->id }}" data-order-number="{{ $order->order_number }}">Confirm order</button>
                                    @elseif ($canStart && $order->status === OrderStatus::Confirmed)
                                        <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#order-advance-modal"
                                                data-order-key="{{ $order->order_number }}" data-order-number="{{ $order->order_number }}"
                                                data-to="{{ OrderStatus::Processing->value }}" data-status-label="{{ $startLabel }}">Mark {{ $startLabel }}</button>
                                    @endif
                                    @if ($canDecide)
                                        <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#order-cancel-modal"
                                                data-order-key="{{ $order->order_number }}" data-order-number="{{ $order->order_number }}"
                                                data-title="Cancel order" data-reason="" data-submit-label="Cancel order">Cancel order</button>
                                    @endif
                                </div>
                            </td>
                        @endif
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if ($newOrdersCount > $newOrders->count())
            <div class="p-3 text-center border-top">
                <a href="{{ $viewAll }}" class="f-w-500">View all confirmed orders</a>
            </div>
        @endif
    @endif
</x-admin.card>
