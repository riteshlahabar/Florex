<x-admin.layout title="Orders">
    <h1>Orders</h1>
    <p class="sub">
        Every order, whatever state it is in. The
        <a href="{{ route('admin.orders.queue') }}">confirmation queue</a> is the narrow
        view of what needs a decision now &mdash; this is where you look one up.
        Export from the table; orders are never imported.
    </p>

    <livewire:admin.orders.orders-table />
</x-admin.layout>
