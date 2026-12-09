<x-admin.layout title="Review moderation" :breadcrumbs="['Catalogue' => null, 'Reviews' => null]">
    <x-admin.card title="Review moderation">
        <x-slot:sub>
            Nothing a customer writes is visible until it is published here &mdash; and publishing
            is what moves the product's star rating. The list opens on the reviews still waiting;
            export it from the table. Reviews are never imported.
        </x-slot:sub>
    </x-admin.card>

    <livewire:admin.catalog.reviews-table />
</x-admin.layout>
