<x-admin.layout title="Orders" :breadcrumbs="['Orders' => null, 'All orders' => null]">
    <livewire:admin.orders.orders-table />

    {{-- Outside the Livewire table, so a re-render never drops an open popup. --}}
    @include('admin.orders.modals.actions')
    @include('admin.orders.modals.confirm')
    @if (auth('admin')->user()?->can('orders.fulfil'))
        @include('admin.orders.modals.assign-delivery')
        @include('admin.orders.modals.delivery')
    @endif
</x-admin.layout>
