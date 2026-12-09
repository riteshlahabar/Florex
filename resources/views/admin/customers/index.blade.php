<x-admin.layout title="Customers" :breadcrumbs="['Customers' => null]">
    <x-admin.card title="Customers">
        <x-slot:sub>
            Everyone who has signed in with their phone. Accounts are created by the
            sign-in itself, so there is no import &mdash; export the list from the table.
        </x-slot:sub>
    </x-admin.card>

    <livewire:admin.customers.customers-table />
</x-admin.layout>
