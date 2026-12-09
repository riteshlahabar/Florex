<x-admin.layout title="Orders" :breadcrumbs="['Orders' => null, 'All orders' => null]">
    <x-admin.card title="Orders">
        <x-slot:sub>
            Every order, whatever state it is in. The
            <a href="{{ route('admin.orders.queue') }}">confirmation queue</a> is the narrow
            view of what needs a decision now &mdash; this is where you look one up.
            Export from the table; orders are never imported.
        </x-slot:sub>
    </x-admin.card>

    <livewire:admin.orders.orders-table />
</x-admin.layout>
