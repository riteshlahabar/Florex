<x-admin.layout title="Messages" :breadcrumbs="['Customers' => null, 'Messages' => null]">
    <x-admin.card title="Messages">
        <x-slot:sub>
            What customers sent through the Contact page. Move each one to In progress
            when you pick it up and to Closed when it is answered. Export the list from the table;
            there is no import, since each message is a customer's own words.
        </x-slot:sub>
    </x-admin.card>

    <livewire:admin.customers.messages-table />
</x-admin.layout>
