{{-- Who has the order now, and the button that changes it. Staff only. --}}
<x-admin.card title="Delivery person">
    @if ($order->deliveryStaff)
        <p class="mb-0">
            <strong>{{ $order->deliveryStaff->label() }}</strong><br>
            <span class="f-light">{{ $order->deliveryStaff->phone }}</span>
            @if ($order->deliveryStaff->vehicle_details)<br><span class="f-light">{{ $order->deliveryStaff->vehicle_details }}</span>@endif
        </p>
    @else
        <p class="f-light mb-0">Not assigned.</p>
    @endif

    @if ($order->status->isAssignable() && auth('admin')->user()?->can('orders.fulfil'))
        <button type="button" class="btn btn-outline-primary mt-3" data-bs-toggle="modal" data-bs-target="#order-assign-modal"
                data-order-key="{{ $order->order_number }}" data-order-number="{{ $order->order_number }}" data-staff-id="{{ $order->delivery_staff_id }}">
            {{ $order->deliveryStaff ? 'Change delivery person' : 'Assign delivery person' }}
        </button>
    @endif
</x-admin.card>
