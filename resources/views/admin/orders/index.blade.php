<x-admin.layout title="Orders" :breadcrumbs="['Orders' => null, 'All orders' => null]">
    <livewire:admin.orders.orders-table />

    {{-- Outside the Livewire table, so a re-render never drops an open popup. --}}
    @include('admin.orders.modals.actions')
    @include('admin.orders.modals.confirm')
</x-admin.layout>
