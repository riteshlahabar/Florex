<x-admin.layout title="Deliveries" :breadcrumbs="['Delivery' => null, 'Deliveries' => null]">
    @if (auth('admin')->user()?->can('orders.fulfil'))
        @include('admin.delivery.partials.assign-many')
    @endif

    <livewire:admin.orders.deliveries-table />

    {{-- Outside the Livewire table, so a re-render never drops an open popup. --}}
    @include('admin.orders.modals.actions')
    @if (auth('admin')->user()?->can('orders.fulfil'))
        @include('admin.orders.modals.assign-delivery')
        @include('admin.orders.modals.delivery')
    @endif
</x-admin.layout>
