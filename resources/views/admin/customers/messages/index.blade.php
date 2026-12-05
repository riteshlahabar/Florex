<x-admin.layout title="Messages">
    <h1>Messages</h1>
    <p class="sub">
        What customers sent through the Contact page. Move each one to In progress
        when you pick it up and to Closed when it is answered. Export the list from the table;
        there is no import, since each message is a customer's own words.
    </p>

    <livewire:admin.customers.messages-table />
</x-admin.layout>
