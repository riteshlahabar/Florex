@php
    use App\Support\Dates;
    use Florex\Orders\Enums\OrderStatus;
    use Florex\Orders\Support\LatePayment;
    use Florex\Orders\Support\OrderBadge;
    use Florex\Orders\Support\OrderStatusLabel;
@endphp

<x-admin.layout :title="'Order '.$order->order_number" :heading="$order->order_number"
                :breadcrumbs="['Orders' => null, 'All orders' => route('admin.orders.index'), $order->order_number => null]">
    <div class="card">
        <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <span class="badge {{ OrderBadge::status($order->status) }}">{{ OrderStatusLabel::for($order->status) }}</span>
                <span class="badge {{ OrderBadge::payment($order->payment_status) }}">{{ $order->payment_status->label() }}</span>
                <span class="badge badge-light-secondary">{{ $order->payment_method->label() }}</span>
                <p class="f-light mt-2 mb-0">Placed {{ Dates::dateTime($order->placed_at) }} &middot; {{ $order->total_paise->format() }}</p>
            </div>
            <a href="{{ route('admin.orders.packing-slip', $order->order_number) }}" class="btn btn-outline-primary" target="_blank" rel="noopener">Packing slip</a>
        </div>
    </div>

    @if ($order->rejection_reason)
        {{-- The customer was told this, so staff must be able to see it. --}}
        <div class="alert alert-light-danger txt-danger border-left-danger" role="alert">Turned down: {{ $order->rejection_reason }}</div>
    @endif
    @if ($order->cancellation_requested_at)
        <div class="alert alert-light-warning txt-warning border-left-warning" role="alert">
            <strong>Cancellation requested</strong> on {{ Dates::dateTime($order->cancellation_requested_at) }}: {{ $order->cancellation_request_reason }}
        </div>
    @endif
    @if (LatePayment::isOn($order))
        <div class="alert alert-light-danger txt-danger border-left-danger" role="alert">
            <strong>Late payment - needs review.</strong> Razorpay received {{ $order->total_paise->format() }} after this order had {{ $order->status === OrderStatus::Expired ? 'expired' : 'been cancelled' }}. Check it in Razorpay before refunding.
        </div>
    @endif

    <div class="row">
        <div class="col-xl-8">
            @include('admin.orders.partials.items', ['order' => $order])

            <x-admin.card title="Status history" body-class="p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="bg-primary">
                            <tr>
                                <th scope="col">When</th>
                                <th scope="col">Became</th>
                                <th scope="col">By</th>
                                <th scope="col">Note</th>
                            </tr>
                        </thead>
                        <tbody>
                        @foreach ($order->statusHistory->sortBy('id') as $entry)
                            <tr>
                                <td class="text-nowrap">{{ Dates::dateTime($entry->created_at) }}</td>
                                <td>{{ OrderStatusLabel::for($entry->to_status) }}</td>
                                <td>{{ $actors[$entry->id] }}</td>
                                <td>{{ $entry->note }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </x-admin.card>

            @include('admin.orders.partials.delivery-history', ['order' => $order])

            @include('admin.orders.partials.notes', ['order' => $order])
        </div>

        <div class="col-xl-4">
            <x-admin.card title="Customer">
                @if ($order->user)
                    <p class="mb-0">
                        @if (auth('admin')->user()?->can('customers.view'))
                            <a href="{{ route('admin.customers.show', $order->user) }}">{{ $order->user->name ?: $order->user->email }}</a>
                        @else
                            {{ $order->user->name ?: $order->user->email }}
                        @endif
                        <br><span class="f-light">{{ $order->user->email }}</span>
                        @if ($order->user->phone)<br><span class="f-light">{{ $order->user->phone }}</span>@endif
                    </p>
                @else
                    <p class="f-light mb-0">No customer account on record.</p>
                @endif
            </x-admin.card>

            <x-admin.card title="Delivery address">
                <p class="mb-0">
                    <strong>{{ $order->recipient_name }}</strong><br>
                    <span class="f-light">{{ $order->recipient_phone }}</span><br>
                    <x-address-lines :of="$order" />
                </p>
                @if ($order->special_instructions)
                    <p class="mt-3 mb-0"><span class="f-light">Instructions:</span> <strong>{{ $order->special_instructions }}</strong></p>
                @endif
            </x-admin.card>

            <x-admin.card title="Delivery slot">
                <p class="mb-0">{{ Dates::date($order->delivery_date) }}<br><span class="f-light">{{ $order->slot?->label }}</span></p>
            </x-admin.card>

            @include('admin.orders.partials.delivery-person', ['order' => $order])

            @include('admin.orders.partials.payment', ['order' => $order])
        </div>
    </div>

    @if ($order->status->isAssignable() && auth('admin')->user()?->can('orders.fulfil'))
        @include('admin.orders.modals.assign-delivery')
    @endif
</x-admin.layout>
